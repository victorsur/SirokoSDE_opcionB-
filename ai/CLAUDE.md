# CLAUDE.md — Instrucciones para el agente de IA

> ⚠️ **REGLA PRIORITARIA — ANTE CUALQUIER DUDA, PREGUNTAR SIEMPRE**
> Si en algún momento tienes dudas sobre qué solución aplicar, qué decisión
> arquitectónica tomar, qué tecnología usar o cómo resolver un conflicto de
> diseño, **detente y consulta al usuario antes de actuar**. No asumas,
> no elijas la opción "por defecto" ni la más común. La decisión final
> siempre la toma el desarrollador.

Este archivo define las reglas que el asistente de IA debe seguir durante
toda la implementación del proyecto **Semantic Discovery Engine**.

---

## Contexto del proyecto

Motor de búsqueda semántica en PHP/Symfony con Arquitectura Hexagonal, DDD y CQRS.
Lee `/ai/PLAN.md` antes de cualquier implementación.

---

## Reglas de arquitectura (NO negociables)

### Dominio puro
- Las clases en `src/Product/Domain/` NO deben importar NADA de Symfony, Doctrine,
  OpenAI ni ninguna librería externa. Solo PHP puro y clases del propio dominio.
- Los Value Objects deben validar sus invariantes en el constructor.
- Los VOs son inmutables: todos sus campos son `readonly`.

### Separación de capas
- `Domain` → solo depende de PHP y otras clases de `Domain/`
- `Application` → depende de `Domain/` y sus propios `Port/`
- `Infrastructure` → depende de todo, implementa los puertos
- **NUNCA** invertir esta jerarquía

### CQRS
- Commands: modifican estado, no retornan datos de dominio (pueden retornar IDs).
- Queries: retornan datos, no modifican estado.
- Handlers se registran con `#[AsMessageHandler(bus: 'command.bus')]` o `query.bus`.

---

## Reglas de código

- `declare(strict_types=1)` en TODOS los archivos PHP.
- Tipado estricto en todas las firmas: sin `mixed` salvo estrictamente necesario.
- Docblocks para arrays: `/** @return array{product: Product, score: float}[] */`
- Nombres en inglés para el código; comentarios y docs pueden ser en español.
- Excepciones de dominio extienden `\InvalidArgumentException` o `\RuntimeException`.
- Sin getters/setters innecesarios: exponer solo lo que el dominio necesita.

---

## Reglas de testing

- Tests unitarios: **cero** llamadas a DB ni a APIs externas. Usar mocks/stubs.
- Tests de integración: usar la base de datos real en Docker.
- Nombrar tests: `test_<condición>_<resultado_esperado>` en inglés.
- Cobertura mínima esperada: 80% en Domain y Application.

---

## Qué NO hacer

- NO usar `float` para valores monetarios.
- NO poner lógica de negocio en controllers.
- NO usar Doctrine ORM en este proyecto (solo DBAL).
- NO hardcodear la dimensión del embedding: usar la constante `Embedding::DIMENSION = 1536`.
- NO exponer el embedding en la API de respuesta (es dato interno).
- NO ignorar excepciones silenciosamente en los handlers.

---

## Dimensiones de embedding

`text-embedding-3-small` produce **1536 dimensiones**. El VO `Embedding` valida esto.
Si se cambia el modelo, actualizar `Embedding::DIMENSION` y la migración.

---

## Variables de entorno sensibles

- `OPENAI_API_KEY` se define en `.env.local` (gitignoreado).
- `.env.local.example` contiene `OPENAI_API_KEY=your_key_here` como guía.
- En tests, el `EmbeddingGenerator` se mockea; NO se usa la API real.

