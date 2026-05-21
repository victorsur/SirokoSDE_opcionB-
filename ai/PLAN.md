# PLAN — Semantic Discovery Engine (SDE)

> Documento de especificación funcional y técnica diseñado para guiar la implementación
> con IA. Debe ser interpretado por un agente de desarrollo para generar código coherente
> con el diseño aquí definido.

---

## 1. Descripción del sistema

Motor de búsqueda semántica de productos. Permite a un usuario buscar por **intención**
(ej: "camiseta roja para el frío") y obtener resultados ordenados por relevancia semántica,
no por coincidencia exacta de palabras clave.

El sistema convierte tanto los productos como las consultas en vectores de alta dimensión
(*embeddings*) usando la API de OpenAI (`text-embedding-3-small`, 1536 dimensiones) y
realiza búsquedas por similitud coseno sobre PostgreSQL con la extensión `pgvector`.

---

## 2. Stack tecnológico

| Capa              | Tecnología                                   |
|-------------------|----------------------------------------------|
| Lenguaje          | PHP 8.3                                      |
| Framework         | Symfony 7.2                                  |
| Base de datos     | PostgreSQL 16 + pgvector                     |
| Índice vectorial  | HNSW (m=16, ef_construction=64)              |
| Embeddings        | OpenAI `text-embedding-3-small` (1536 dims)  |
| Persistencia      | Doctrine DBAL 4 (sin ORM, dominio puro)      |
| Bus CQRS          | Symfony Messenger                            |
| Documentación API | NelmioApiDocBundle                           |
| Contenedores      | Docker Compose                               |
| Tests             | PHPUnit 11                                   |

---

## 3. Reglas de negocio

1. **Un producto indexado debe tener**: ID único (UUID v4), nombre (no vacío, máx. 255 chars),
   descripción (no vacía) y un embedding generado automáticamente.
2. **El embedding se genera concatenando**: `nombre + " " + descripción` del producto.
3. **Un producto no puede indexarse sin embedding**: si la API de OpenAI falla, la
   operación es rechazada con error explícito.
4. **Re-indexar un producto** (mismo ID) actualiza su nombre, descripción y embedding.
5. **La búsqueda devuelve máximo 10 resultados** por defecto (configurable, máx. 50).
6. **La búsqueda ordena los resultados** por similitud coseno descendente (más relevante primero).
7. **El dominio no conoce Symfony**: ninguna clase en `Domain/` o `Application/` importa
   nada de Symfony ni de Doctrine.

---

## 4. Modelado de dominio

### 4.1 Entidad raíz: `Product`

```php
Product {
    id: ProductId          // UUID v4
    name: ProductName      // string non-empty, max 255
    description: ProductDescription  // string non-empty
    embedding: Embedding   // float[1536]
    createdAt: DateTimeImmutable
}
```

**Constructores:**
- `Product::create(ProductId, ProductName, ProductDescription, Embedding): self`
  → dispara evento `ProductIndexed`
- `Product::reconstitute(ProductId, ProductName, ProductDescription, Embedding, DateTimeImmutable): self`
  → no dispara eventos (reconstrucción desde persistencia)

### 4.2 Value Objects

| VO                   | Tipo interno   | Invariantes                                 |
|----------------------|---------------|---------------------------------------------|
| `ProductId`          | `string`       | UUID v4 válido                              |
| `ProductName`        | `string`       | no vacío, máx. 255 chars                   |
| `ProductDescription` | `string`       | no vacío                                    |
| `Embedding`          | `float[]`      | exactamente 1536 elementos, valores numéricos |

### 4.3 Evento de dominio

```php
ProductIndexed {
    productId: string
    occurredAt: DateTimeImmutable
}
```

### 4.4 Interfaz de repositorio (Domain)

```php
interface ProductRepository {
    public function save(Product $product): void;
    public function findById(ProductId $id): ?Product;
    /**
     * @return array{product: Product, score: float}[]
     */
    public function findSimilar(Embedding $embedding, int $limit = 10): array;
}
```

### 4.5 Puerto de aplicación (Application/Port)

```php
interface EmbeddingGenerator {
    /**
     * @throws EmbeddingGenerationFailedException
     */
    public function generate(string $text): Embedding;
}
```

---

## 5. Casos de uso (CQRS)

### 5.1 Command: IndexProduct

**Propósito**: Indexar un producto generando y persistiendo su embedding.

```
IndexProductCommand {
    id: ?string          // Si null, se genera UUID v4
    name: string
    description: string
}
```

**Flujo (happy path):**
1. Si no se provee `id`, generar UUID v4 nuevo.
2. Crear VOs: `ProductId`, `ProductName`, `ProductDescription`.
3. Llamar a `EmbeddingGenerator::generate("$name $description")`.
4. Crear `Product::create(...)` → genera evento `ProductIndexed`.
5. Llamar a `ProductRepository::save($product)`.
6. Retornar el `ProductId` generado.

**Flujos de error (sad paths):**
- `name` vacío → `InvalidArgumentException` (400)
- `name` > 255 chars → `InvalidArgumentException` (400)
- `description` vacía → `InvalidArgumentException` (400)
- `id` inválido (no UUID) → `InvalidArgumentException` (400)
- `EmbeddingGenerator` falla → `EmbeddingGenerationFailedException` (502)

### 5.2 Query: SearchProducts

**Propósito**: Buscar productos por similitud semántica con una query en lenguaje natural.

```
SearchProductsQuery {
    query: string    // texto de búsqueda del usuario
    limit: int = 10  // máx. 50
}
```

**Flujo (happy path):**
1. Validar que `query` no esté vacío.
2. Llamar a `EmbeddingGenerator::generate($query)`.
3. Llamar a `ProductRepository::findSimilar($embedding, $limit)`.
4. Mapear resultados a `ProductDto[]` con score de similitud.
5. Retornar `SearchProductsResponse`.

**Flujos de error (sad paths):**
- `query` vacía → `InvalidArgumentException` (400)
- `limit` < 1 o > 50 → `InvalidArgumentException` (400)
- `EmbeddingGenerator` falla → `EmbeddingGenerationFailedException` (502)
- Sin resultados → retorna array vacío (200, no error)

---

## 6. Arquitectura

### 6.1 Estructura de capas (Hexagonal)

```
src/
├── Product/
│   ├── Domain/                     ← Núcleo puro. Sin dependencias externas.
│   │   ├── Product.php
│   │   ├── ProductRepository.php   ← Interfaz (puerto primario de salida)
│   │   ├── ValueObject/
│   │   └── Event/
│   ├── Application/                ← Casos de uso. Solo depende del Dominio.
│   │   ├── Port/
│   │   │   └── EmbeddingGenerator.php   ← Puerto secundario de salida
│   │   ├── Command/IndexProduct/
│   │   └── Query/SearchProducts/
│   └── Infrastructure/             ← Adaptadores. Depende de frameworks.
│       ├── Persistence/            ← Adaptador: DBAL repo + VectorType
│       ├── Embedding/              ← Adaptador: OpenAI client
│       └── Http/Controller/        ← Adaptador de entrada HTTP
└── Shared/
    ├── Application/Bus/            ← Interfaces CommandBus / QueryBus
    └── Infrastructure/Bus/         ← Implementación con Symfony Messenger
```

### 6.2 Reglas estrictas de dependencias

- `Domain/` → **no importa nada externo** (ni Symfony, ni Doctrine, ni OpenAI)
- `Application/` → solo importa `Domain/` y sus propios `Port/`
- `Infrastructure/` → puede importar todo, implementa los puertos

### 6.3 CQRS con Symfony Messenger

- **Bus de comandos** (`command.bus`): operaciones de escritura, sin retorno de datos.
  Middleware: `doctrine_transaction` para garantizar atomicidad.
- **Bus de queries** (`query.bus`): operaciones de lectura, retornan datos via `HandledStamp`.
- Los handlers se autodescubren con `#[AsMessageHandler(bus: '...')]`.

---

## 7. Decisiones arquitectónicas

| # | Decisión | Justificación |
|---|----------|---------------|
| 1 | **DBAL en lugar de ORM** | Mantiene el dominio completamente puro (sin anotaciones Doctrine). Control total sobre queries vectoriales nativas. |
| 2 | **PostgreSQL + pgvector** | Autocontenido en Docker. No requiere servicios externos. Soporte nativo de búsqueda vectorial con operadores eficientes. |
| 3 | **Índice HNSW** | Mejor rendimiento que IVFFlat para colecciones pequeñas/medianas. No requiere entrenamiento previo. Búsqueda aproximada con alta precisión. |
| 4 | **text-embedding-3-small** | Mejor relación calidad/coste de OpenAI (2024). 1536 dims. Más capaz que ada-002 en benchmarks semánticos. |
| 5 | **Mock EmbeddingGenerator en tests** | Evita dependencia de la API OpenAI en CI/CD. La API Key se inyecta por .env.local (gitignoreado). |
| 6 | **NelmioApiDocBundle** | Documentación sincronizada con el código. Genera OpenAPI 3.0 desde atributos PHP. |

---

## 8. Restricciones técnicas para el agente de IA

1. **NUNCA** añadir `use Symfony\*` o `use Doctrine\*` en clases bajo `Domain/`.
2. **NUNCA** usar tipos `float` para representar dinero o valores de precisión crítica;
   usar `int` o `string` con escala explícita.
3. **NUNCA** retornar arrays sin tipado docblock en interfaces públicas.
4. **SIEMPRE** usar `declare(strict_types=1)` en todos los archivos PHP.
5. **SIEMPRE** usar constructores privados en VOs con named constructors públicos.
6. Los **tests unitarios** no deben tocar la base de datos ni llamar a OpenAI.
7. El **embedding dimension** es **1536** para `text-embedding-3-small`. No cambiar.
8. La búsqueda usa **similitud coseno** (operador `<=>` de pgvector), no distancia euclidiana.
9. El índice HNSW se crea con `m=16, ef_construction=64`. Documentar si se cambia.

---

## 9. Esquema de base de datos

```sql
CREATE EXTENSION IF NOT EXISTS vector;

CREATE TABLE products (
    id          UUID         NOT NULL,
    name        VARCHAR(255) NOT NULL,
    description TEXT         NOT NULL,
    embedding   vector(1536) NOT NULL,
    created_at  TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
    PRIMARY KEY (id)
);

-- Índice HNSW para búsqueda por similitud coseno
CREATE INDEX products_embedding_hnsw_idx
    ON products
    USING hnsw (embedding vector_cosine_ops)
    WITH (m = 16, ef_construction = 64);
```

---

## 10. API HTTP

### POST /api/products — Indexar producto

**Request:**
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000",  // opcional
  "name": "Camiseta térmica roja",
  "description": "Camiseta de manga larga con forro polar interior, ideal para el frío"
}
```

**Response 201:**
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000"
}
```

**Response 400:**
```json
{
  "error": "Product name cannot be empty"
}
```

### GET /api/search — Buscar por similitud semántica

**Request:** `GET /api/search?q=camiseta+roja+para+el+frío&limit=5`

**Response 200:**
```json
{
  "results": [
    {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "name": "Camiseta térmica roja",
      "description": "Camiseta de manga larga con forro polar interior...",
      "score": 0.9821
    }
  ],
  "query": "camiseta roja para el frío",
  "total": 1
}
```

