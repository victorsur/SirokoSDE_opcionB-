# DECISIONS.md — Decisiones frente a la IA

Registro de momentos donde la IA propuso una solución y se decidió lo contrario
basándose en criterio senior.

---

## 1. PostgreSQL + pgvector vs Elasticsearch

**IA propuso:** Usar Elasticsearch como motor de búsqueda semántica, con un índice
de vectores densos (dense vector field) y KNN search.

**Decisión contraria:** Usar **PostgreSQL + pgvector**.

**Justificación:**

- **Reduce complejidad operacional**: pgvector corre como extensión dentro del propio
  PostgreSQL, sin necesidad de gestionar un clúster adicional.
- **Evita duplicidad de persistencia**: con Elasticsearch habría dos fuentes de verdad
  (PG para datos relacionales + ES para búsqueda), con el coste de sincronización que eso implica.
- **Permite búsqueda vectorial eficiente**: pgvector con índice HNSW ofrece búsquedas
  de similitud coseno con latencia < 5ms para el volumen esperado en esta prueba.
- **Acelera el desarrollo del MVP**: una sola tecnología de persistencia significa menos
  infraestructura Docker, menos configuración y menos superficie de fallo.
- **Adecuada para el volumen de la prueba técnica**: para catálogos de miles o decenas
  de miles de productos, pgvector es más que suficiente y su rendimiento está demostrado.

**Consideración futura:** En un entorno de gran escala podría valorarse una arquitectura
híbrida con Elasticsearch/OpenSearch para combinar:
- búsqueda léxica (BM25) con búsqueda semántica (KNN),
- filtros avanzados y agregaciones sobre metadatos de producto,
- y ranking híbrido semántico (Reciprocal Rank Fusion o modelos de reranking).

En ese contexto, pgvector seguiría siendo válido como capa de persistencia principal,
delegando la búsqueda al motor especializado.

---

## 2. IVFFlat vs HNSW para el índice vectorial

**IA propuso:** Usar `IVFFlat` como índice pgvector por ser el ejemplo más común en la documentación.

**Decisión contraria:** Usar **HNSW** (`m=16, ef_construction=64`).

**Justificación:** IVFFlat requiere un paso previo de entrenamiento (`VACUUM ANALYZE`
con datos suficientes) y su rendimiento se degrada con colecciones pequeñas. HNSW es
un grafo navegable jerárquico que funciona bien desde el primer insert, sin entrenamiento,
y tiene mejor recall-latency tradeoff para catálogos de productos de tamaño medio.

---

## 3. float[] vs string para el valor interno de Embedding

**IA propuso:** Almacenar los valores del embedding como `string` en el VO para evitar
problemas de precisión de punto flotante.

**Decisión contraria:** Usar `float[]` internamente en el VO `Embedding`.

**Justificación:** Los embeddings son representaciones numéricas de alta dimensión donde
la precisión exacta bit-a-bit no es el objetivo (son aproximaciones semánticas). Usar
`float[]` es semánticamente correcto, más eficiente en memoria, y el cast a/desde string
solo ocurre en el borde entre infraestructura y PG, que es el lugar correcto.

---

## 4. Symfony Messenger vs bus propio para CQRS

**IA propuso:** Implementar un bus de comandos/queries propio con un array de handlers
mapeados manualmente para "evitar la complejidad de Messenger".

**Decisión contraria:** Usar **Symfony Messenger** como implementación del bus.

**Justificación:** Implementar un bus propio en una prueba técnica que evalúa "soltura
con Symfony" es contraproducente. Messenger ya tiene manejo de middleware, transacciones,
reintentos y es la solución idiomática del ecosistema. El dominio sigue desacoplado
porque los handlers usan `#[AsMessageHandler]` en la capa de infraestructura/aplicación,
no en el dominio.

---

## 5. NelmioApiDocBundle vs openapi.yaml manual

**IA propuso:** Escribir la especificación OpenAPI a mano en un archivo `openapi.yaml`
para mayor control y precisión contract-first.

**Decisión contraria:** Usar **NelmioApiDocBundle** generando la spec desde atributos PHP.

**Justificación:** Para una prueba de empleo con entrega rápida, la documentación manual
desincroniza con el código al primer refactor. NelmioApiDocBundle mantiene la spec siempre
actualizada, reduce deuda de documentación y muestra conocimiento del ecosistema Symfony.
El contract-first manual solo aportaría valor en un proyecto con múltiples equipos
consumiendo la API.

---

## 6. Mock de EmbeddingGenerator vs API real en tests

**IA propuso:** Usar `VCR` (video cassette recording) para grabar respuestas de OpenAI
y reproducirlas en tests.

**Decisión contraria:** Mockear la interfaz `EmbeddingGenerator` directamente con PHPUnit.

**Justificación:** VCR añade una dependencia extra y complejidad de setup. Los mocks
de PHPUnit son suficientes para verificar que el handler invoca correctamente el generador
de embeddings con el texto correcto. Los tests de integración con la DB real usan un stub
que retorna un embedding predefinido, lo que es más simple, mantenible y no depende de
grabaciones que pueden quedar obsoletas.

---

## 7. Doctrine ORM vs DBAL

**IA propuso:** Usar Doctrine ORM con anotaciones en las entidades de dominio para la persistencia.

**Decisión contraria:** Usar únicamente Doctrine **DBAL** con SQL nativo.

**Justificación:** El requisito explícito es que "el diseño de dominio debe estar
desacoplado del framework". Con ORM, las entidades necesitan anotaciones o atributos
de Doctrine que crean un acoplamiento implícito. Con DBAL, el dominio es PHP puro y el
repositorio en infraestructura traduce manualmente entre filas y objetos de dominio
(`Product::reconstitute()`). Además, DBAL da control total sobre las queries de
similitud vectorial nativas de pgvector (`CAST(:embedding AS vector)`, operador `<=>`),
que el ORM no sabría gestionar sin customizaciones complejas.

