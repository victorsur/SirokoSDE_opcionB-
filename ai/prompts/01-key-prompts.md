# Prompts clave del proceso de desarrollo

## Prompt 1 — Definición inicial del proyecto y stack

**Contexto:** Primera sesión de planificación con el asistente.

**Prompt:**
```
Para una prueba de trabajo me han pedido implementar un Semantic Discovery Engine en PHP/Symfony.
Los requisitos son: endpoint de indexación de productos con embeddings, endpoint de búsqueda semántica,
persistencia en Vector DB, Arquitectura Hexagonal + DDD + CQRS, y testing exhaustivo.
¿Cuál sería el stack más adecuado y qué arquitectura propones?
```

**Resultado/Aprendizaje:** La IA propuso elasticSearch como Vector DB embebida,
`text-embedding-3-small` para embeddings, y Symfony Messenger para CQRS. Se aceptaron
todas estas propuestas tras validarlas. La elección de usar postgreSQL con lgvector y de usar HNSW sobre IVFFlat fue una
decisión propia (ver DECISIONS.md #2).

---

## Prompt 2 — Diseño del dominio DDD

**Contexto:** Diseño de la capa de dominio.

**Prompt:**
```
Diseña la capa de dominio para un Product en un motor de búsqueda semántica.
El producto tiene: ID (UUID), nombre, descripción y un embedding de 1536 dimensiones.
El dominio debe ser puro PHP sin dependencias de frameworks. Incluye VOs, entidad raíz,
eventos de dominio e interfaz de repositorio.
```

**Resultado/Aprendizaje:** La IA generó un diseño limpio. Se rechazó la propuesta de
usar `float` como único tipo para Embedding y se decidió usar un VO `Embedding` con
validación de dimensión (ver DECISIONS.md #3). También se añadió el constructor
`reconstitute()` como named constructor para reconstruir desde persistencia sin
disparar eventos.

---

## Prompt 3 — Repository con DBAL y pgvector

**Contexto:** Implementación del repositorio con búsqueda vectorial.

**Prompt:**
```
Implementa un ProductRepository usando Doctrine DBAL (no ORM) con PostgreSQL + pgvector.
El método findSimilar debe hacer una búsqueda por similitud coseno usando el operador <=>
de pgvector. Usa índice HNSW. El dominio debe estar completamente desacoplado de Doctrine.
```

**Resultado/Aprendizaje:** La IA propuso inicialmente usar Doctrine ORM con anotaciones
(ver DECISIONS.md #1). Tras rechazar eso, generó una implementación DBAL correcta con
SQL nativo y reconstitución manual de entidades. Se tuvo que corregir el casting del
parámetro vector: `CAST(:queryVector AS vector)` en lugar de `:queryVector::vector`
para compatibilidad con los named parameters de PDO/DBAL.

---

## Prompt 4 — Tests unitarios de handlers CQRS

**Contexto:** Escritura de tests para los command/query handlers.

**Prompt:**
```
Escribe tests unitarios con PHPUnit 11 para IndexProductCommandHandler y
SearchProductsQueryHandler. Usa mocks para EmbeddingGenerator y ProductRepository.
Cubre: happy path, embedding generation failure, validation errors en los VOs.
No deben llamar a la DB ni a OpenAI.
```

**Resultado/Aprendizaje:** Los tests generados por la IA inicialmente usaban
`$this->getMockBuilder()` de forma verbosa. Se simplificó usando `createMock()`
y `createStub()`. También se detectó que los tests de sad path para VOs deben
testear las excepciones dentro del handler, no en el handler mismo (los VOs lanzan
la excepción).

---

## Prompt 5 — Docker Compose con pgvector

**Contexto:** Configuración del entorno de desarrollo.

**Prompt:**
```
Crea un docker-compose.yml para el proyecto con: PHP 8.3-fpm, Nginx, y PostgreSQL 16
con extensión pgvector. El entorno debe levantarse con 'docker-compose up' y la app
quedar disponible en localhost:8080. Incluye healthcheck en Postgres.
```

**Resultado/Aprendizaje:** La IA usó la imagen oficial `pgvector/pgvector:pg16`
que ya incluye la extensión. Se añadió el healthcheck con `pg_isready` y el
`depends_on: condition: service_healthy` para asegurar que PHP no arranque antes
de que Postgres esté listo. Se rechazó la propuesta de incluir Redis (innecesario
para el scope de la prueba).

