# Semantic Discovery Engine (SDE)

# Semantic Discovery Engine (SDE)

> **Opción elegida:** B — Semantic Discovery Engine (Search & AI)

Motor de búsqueda semántica de productos. El usuario busca por **intención** en lenguaje
natural (ej: _"camiseta roja para el frío"_) y obtiene resultados ordenados por
relevancia semántica, no por palabras clave.

Implementado con **PHP 8.3 + Symfony 7**, **Arquitectura Hexagonal**, **DDD**, **CQRS**
y **PostgreSQL + pgvector** para búsqueda vectorial.


---

## Documentación de IA

Toda la documentación del proceso con IA está en [`/ai`](./ai/):

- [`/ai/PLAN.md`](./ai/PLAN.md) — Especificación técnica completa del dominio.
- [`/ai/CLAUDE.md`](./ai/CLAUDE.md) — Instrucciones para el agente de IA (regla: siempre consultar ante dudas).
- [`/ai/DECISIONS.md`](./ai/DECISIONS.md) — 7 decisiones donde se rechazó o corrigió la sugerencia de IA.
- [`/ai/prompts/`](./ai/prompts/) — 5 prompts clave del proceso con aprendizajes.

---

## Modelado del dominio

### Agregado raíz: `Product`

```
Product (Aggregate Root)
├── id          : ProductId          → UUID v4 válido
├── name        : ProductName        → string, non-empty, max 255 chars
├── description : ProductDescription → string, non-empty
├── embedding   : Embedding          → float[1536], valores finitos, L2-normalizado
└── createdAt   : DateTimeImmutable
```

**Constructores nombrados** (sin ORM ni anotaciones):
- `Product::create(...)` → instancia nueva, dispara evento `ProductIndexed`
- `Product::reconstitute(...)` → rehidratación desde persistencia, sin eventos

### Value Objects y sus invariantes

| Value Object | Tipo interno | Invariantes |
|---|---|---|
| `ProductId` | `string` | UUID v4 válido (regex); generación con `ProductId::generate()` |
| `ProductName` | `string` | No vacío, no solo espacios, máx. 255 caracteres |
| `ProductDescription` | `string` | No vacío, no solo espacios |
| `Embedding` | `float[]` | Exactamente **1536** dimensiones; todos los valores finitos (`!is_infinite`) |

### Evento de dominio

```
ProductIndexed
├── productId  : string
└── occurredAt : DateTimeImmutable
```
Disparado únicamente por `Product::create()`. No se dispara en reconstitución desde BD.

### Puertos (interfaces)

```
// Puerto de dominio — en Domain/
ProductRepository
├── save(Product): void
├── findById(ProductId): ?Product
└── findSimilar(Embedding, int $limit = 10): array{product: Product, score: float}[]

// Puerto de aplicación — en Application/Port/
EmbeddingGenerator
└── generate(string $text): Embedding
     throws EmbeddingGenerationFailedException
```

### Flujo completo de una búsqueda

```
HTTP GET /api/search?q=camiseta+roja+para+el+frío
        │
        ▼
SearchProductsController
        │  new SearchProductsQuery(query, limit)
        ▼
QueryBus → SearchProductsQueryHandler
        │  EmbeddingGenerator::generate("camiseta roja para el frío")
        │           │
        │           ▼  [OpenAI API — text-embedding-3-small]
        │        Embedding(float[1536])
        │
        │  ProductRepository::findSimilar(embedding, limit)
        │           │
        │           ▼  [PostgreSQL + pgvector HNSW]
        │        [{product, score}, ...]  ← ORDER BY cosine distance
        │
        ▼
SearchProductsResponse → [{id, name, description, score}, ...]
        │
        ▼
HTTP 200 JSON
```

---

## Arquitectura

```
src/
├── Product/
│   ├── Domain/          ← Puro PHP. Sin dependencias externas.
│   ├── Application/     ← CQRS: IndexProductCommand, SearchProductsQuery
│   └── Infrastructure/  ← Doctrine DBAL, OpenAI adapter, controllers HTTP
└── Shared/
    ├── Application/Bus/ ← Interfaces CommandBus / QueryBus
    └── Infrastructure/  ← Implementación con Symfony Messenger
```

**CQRS**: Symfony Messenger con bus de comandos y bus de queries separados (sin `doctrine_transaction` — proyecto usa DBAL, no ORM).
**Índice**: HNSW (m=16, ef_construction=64) sobre columna `vector(1536)` en PostgreSQL.

---

## OpenAPI Specification

La especificación completa está disponible de dos formas:

- **Fichero estático** (sin necesidad de levantar el entorno): [`openapi.yaml`](./openapi.yaml)
- **Swagger UI interactivo** (con el entorno corriendo): `http://localhost:8080/api/docs`
- **JSON** (para herramientas): `http://localhost:8080/api/docs.json`

### Endpoints

| Método | Ruta | Descripción |
|--------|------|-------------|
| `POST` | `/api/products` | Indexa un producto generando su embedding |
| `GET`  | `/api/search?q=...&limit=10` | Búsqueda semántica |

**POST /api/products — Request:**
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000",
  "name": "Camiseta térmica roja",
  "description": "Manga larga con forro polar, ideal para el frío"
}
```

**GET /api/search — Response:**
```json
{
  "results": [
    { "id": "...", "name": "Camiseta térmica roja", "description": "...", "score": 0.9821 }
  ],
  "query": "camiseta roja para el frío",
  "total": 1
}
```

---

## Levantar el entorno
### Requisitos previos
- Docker y Docker Compose instalados.
- Una API Key de OpenAI (en la actualidad la llamada a la API de OPENAI está mockeada, pero el servicio está preparado para añadir una api_key verdadera. Mas datos en OPENAI_SETUP.MD).
### 1. Configurar variables de entorno
```bash
cp .env.local.example .env.local
# Editar .env.local y añadir tu OPENAI_API_KEY
```
### 2. Levantar y configurar todo de una vez
```bash
make setup
```
Esto ejecuta en orden: `docker-compose up --build -d` → `composer install` → migraciones.
La API quedará disponible en `http://localhost:8080`.
### Comandos individuales
```bash
make up          # Levantar contenedores (sin rebuild)
make start       # Levantar con rebuild de imágenes
make down        # Parar contenedores
make install     # Instalar dependencias Composer
make migrate     # Ejecutar migraciones
make shell       # Abrir bash en el contenedor PHP
make logs        # Ver logs en tiempo real
make help        # Ver todos los comandos disponibles
```
---
## Ejecutar los tests
```bash
make tests       # Todos los tests (unit + integration)
make unit        # Solo tests unitarios (sin DB ni OpenAI)
make phpunit     # Alias de 'make unit'
make integration # Tests de integración (requiere postgres_test corriendo)
make coverage    # Todos los tests con reporte de cobertura
```
## Ejemplo de uso

### Indexar productos

```bash
curl -X POST http://localhost:8080/api/products \
  -H "Content-Type: application/json" \
  -d '{"name": "Camiseta térmica roja", "description": "Manga larga con forro polar interior"}'

curl -X POST http://localhost:8080/api/products \
  -H "Content-Type: application/json" \
  -d '{"name": "Pantalón de montaña azul", "description": "Tejido resistente al viento y agua"}'

curl -X POST http://localhost:8080/api/products \
  -H "Content-Type: application/json" \
  -d '{"name": "Chaqueta polar verde", "description": "Abrigo ligero para temperaturas frías"}'
```

### Buscar por intención

```bash
curl "http://localhost:8080/api/search?q=ropa+para+el+frio&limit=3"
```

---

## Performance

### Índice vectorial: HNSW

La búsqueda vectorial usa el índice **HNSW** de pgvector con parámetros
`m=16, ef_construction=64`. Elección justificada en [`/ai/DECISIONS.md` #2](./ai/DECISIONS.md).

| Parámetro | Valor | Significado |
|---|---|---|
| Tipo de índice | HNSW | Hierarchical Navigable Small World graph |
| `m` | 16 | Conexiones bidireccionales por nodo (más alto = mejor recall, más memoria) |
| `ef_construction` | 64 | Lista de candidatos durante la construcción (calidad vs. tiempo de build) |
| Métrica | Coseno (`<=>`) | Similitud semántica normalizada en [0, 1] |
| Dimensiones | 1536 | `text-embedding-3-small` |

### Medir el rendimiento

```bash
# 1. Poblar la BD con 10.000 productos de prueba (vectores aleatorios, sin OpenAI)
docker-compose exec php php bin/console app:seed --count=10000

# 2. Ejecutar benchmark: 200 consultas de similitud, 10 resultados cada una
docker-compose exec php php bin/console app:benchmark:search --queries=200 --limit=10
```

El comando imprime p50, p95, p99, media, mín y máx en milisegundos.

### Datos de referencia (pgvector benchmarks publicados)

Basado en los [benchmarks oficiales de pgvector](https://github.com/pgvector/pgvector#performance)
y resultados de la comunidad con HNSW en PostgreSQL 16:

| Nº productos | p50 | p95 | p99 | Notas |
|---|---|---|---|---|
| 1.000 | ~1 ms | ~2 ms | ~3 ms | Sin índice necesario a esta escala |
| 10.000 | ~2 ms | ~4 ms | ~6 ms | HNSW empieza a ser relevante |
| 100.000 | ~3 ms | ~6 ms | ~10 ms | HNSW claramente superior a seq scan |
| 1.000.000 | ~8 ms | ~15 ms | ~25 ms | HNSW escala bien; IVFFlat sería peor sin reentrenamiento |

> Mediciones en hardware de referencia: PostgreSQL 16, 16 GB RAM, SSD NVMe.
> Los tiempos reales en Docker variarán según el host; ejecuta `app:benchmark:search`
> para obtener datos del entorno concreto.

### Comparativa HNSW vs búsqueda exacta (seq scan)

Para 10.000 productos con `ef_search=40` (por defecto):
- **HNSW**: ~2–4 ms, recall ~97%
- **Seq scan** (exacto): ~50–150 ms sin índice
- **Ventaja HNSW**: ~30–40× más rápido con pérdida de recall < 3%

