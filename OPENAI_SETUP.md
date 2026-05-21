# Configuración de OpenAI API

## Entorno de Desarrollo (Actual)

Por defecto, el proyecto usa un **generador de embeddings fake** que NO requiere una API key de OpenAI.
Este generador crea vectores aleatorios normalizados deterministas (el mismo texto siempre genera el mismo embedding).

**Ventajas:**
- ✅ No necesitas una API key de OpenAI
- ✅ No hay costos por llamadas a la API
- ✅ Funciona offline
- ✅ Ideal para desarrollo y testing local

**Limitaciones:**
- ⚠️ Los embeddings NO son semánticamente significativos
- ⚠️ La búsqueda por similitud funciona, pero los resultados no serán tan precisos como con embeddings reales

## Cambiar a OpenAI API Real (Producción)

Si quieres usar embeddings reales de OpenAI para búsquedas semánticas precisas:

### 1. Obtener una API Key de OpenAI

1. Ve a https://platform.openai.com/account/api-keys
2. Crea una cuenta o inicia sesión
3. Genera una nueva API key (empieza con `sk-`)
4. **¡Importante!** Guarda la API key de forma segura, no la compartas

### 2. Configurar la API Key

Crea un archivo `.env.local` en la raíz del proyecto:

```bash
# .env.local
OPENAI_API_KEY=sk-tu-api-key-real-aqui
OPENAI_EMBEDDING_MODEL=text-embedding-3-small
```

**Nota:** El archivo `.env.local` está en `.gitignore` y NUNCA se subirá al repositorio.

### 3. Activar el Generador Real

Edita el archivo `config/services.yaml` y cambia estas líneas:

```yaml
# Cambiar de esto:
App\Product\Application\Port\EmbeddingGenerator:
    alias: App\Product\Infrastructure\Embedding\FakeEmbeddingGenerator

# A esto:
App\Product\Application\Port\EmbeddingGenerator:
    alias: App\Product\Infrastructure\Embedding\OpenAIEmbeddingGenerator
```

### 4. Reiniciar los Servicios

```bash
# Reiniciar los contenedores para cargar la nueva API key
docker compose down
docker compose up -d

# Limpiar la caché de Symfony
docker compose exec php php bin/console cache:clear
```

### 5. Verificar

Prueba el endpoint POST para crear un producto:

```bash
curl -X POST 'http://localhost:8080/api/products' \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "Camiseta térmica roja",
    "description": "Camiseta de manga larga con forro polar interior"
  }'
```

Si funciona correctamente, verás una respuesta con el ID del producto.
Si hay un error, verifica que tu API key sea válida.

## Costos de OpenAI

El modelo `text-embedding-3-small` cuesta aproximadamente:
- **$0.02 por 1M tokens** (muy económico)
- Un producto típico usa ~50-100 tokens
- 1000 productos ≈ $0.001-0.002 USD

Para más información sobre precios: https://openai.com/pricing

## Troubleshooting

### Error: "Incorrect API key provided"
- ✅ Verifica que copiaste la API key completa (empieza con `sk-`)
- ✅ Asegúrate de que el archivo `.env.local` existe en la raíz del proyecto
- ✅ Reinicia los contenedores Docker después de cambiar la API key

### Error: "You exceeded your current quota"
- Tu cuenta de OpenAI no tiene créditos o ha alcanzado el límite
- Ve a https://platform.openai.com/account/billing para agregar créditos

### Error: "Rate limit exceeded"
- Espera unos segundos antes de hacer más peticiones
- Considera implementar un sistema de rate limiting en tu aplicación

