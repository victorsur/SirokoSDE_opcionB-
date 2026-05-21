# Semantic Discovery Engine (Search & AI)

Diseñar un motor de búsqueda semántica que permita encontrar productos basándose en la
intención del usuario, no solo en palabras clave (ej: buscar "camiseta roja para el frío" y que
devuelva camisetas térmicas rojas).

# Requerimientos:
● Un proceso/endpoint para indexar productos (generación de embeddings simple
mediante API externa).

● Un endpoint de búsqueda que devuelva productos ordenados por relevancia
semántica.

● Persistencia de los productos y sus vectores (puedes usar una Vector DB o una
implementación sencilla).

● El diseño de dominio debe estar desacoplado del framework (Symfony).

● Uso sólido de Arquitectura Hexagonal y DDD (entidades, value objects,
agregados).

● Soltura aplicando CQRS.

● Testing exhaustivo: máxima cobertura de casos de uso.

● Performance: Justificada y medida con datos.

# Uso de IA (Obligatorio y Evaluable)
La IA forma parte de nuestro flujo diario. No buscamos que la uses para escribir
código más rápido, sino para pensar mejor y decidir con criterio. La aplicación de
asistentes (Claude Code, Cursor, Copilot, etc.) se evalúa al mismo nivel que el código.
Qué debes entregar (Carpeta /ai)
1. PLAN. — debe ser un fichero —o conjunto de ficheros— de especificación
   funcional y técnica pensado para guiar la implementación con IA.
   Este documento debe definir de forma clara y sin ambigüedades:
- Las reglas de negocio del reto elegido.
- El modelado de la capa de dominio: entidades, value objects, agregados,
  servicios de dominio y eventos, si aplican.
- Los casos de uso principales y sus flujos de trabajo.
- El comportamiento esperado en diferentes casuísticas, incluyendo tanto
  *happy paths* como *sad paths*.
- Las decisiones arquitectónicas relevantes que el agente debe respetar
  durante la implementación.
- Las restricciones técnicas o de diseño que eviten soluciones incorrectas,
  acopladas o demasiado genéricas.
  El objetivo de este fichero es que pueda ser interpretado por un modelo de IA o
  agente de desarrollo para implementar la solución de forma coherente con el diseño
  planteado.
  Puedes ayudarte de un agente para construir este `Plan` y también para llevar a
  cabo la implementación. Si utilizas agentes personalizados, inclúyelos dentro del
  directorio `/ai/agents`.
2. Skills y Reglas: Instrucciones personalizadas, agentes o archivos de configuración
   (.cursorrules, CLAUDE.md, etc.) que hayas creado para mantener la
   coherencia del proyecto.

3. DECISIONS.md — Decisiones frente a la IA: Registro breve (4-6 entradas) de
   momentos donde la IA propuso algo y tú decidiste lo contrario basándote en tu
   criterio senior.
4. Prompts clave: Los 3-5 prompts o conversaciones más relevantes del proceso.
5. Trazabilidad en commits: Debe poder inferirse qué es colaboración con IA y qué
   es criterio propio (ej: "Validation added to Money VO; AI suggested float,
   rejected").

Qué vamos a evaluar
● Dirección vs. Dejarse dirigir: Queremos ver iteración con criterio, no el primer
output que te dio la herramienta.
● Coherencia arquitectónica: Que el dominio siga siendo puro a pesar de las
sugerencias genéricas de la IA.
● Detección de errores: Tu capacidad para cazar alucinaciones, APIs inventadas o
tests que no testean nada.
● Honestidad: No penalizamos reconocer que la IA hizo el grueso de una parte
concreta; penalizamos no entender qué generó.

Entrega
Sube el código a un repositorio público y añade en el README:
● Breve descripción del proyecto y opción elegida.
● OpenAPI Specification.
● Modelado del dominio.
● Instrucciones para levantar el entorno con docker-compose up.
● Comando para lanzar los tests.
● Enlace a la carpeta /ai con la documentación de IA.