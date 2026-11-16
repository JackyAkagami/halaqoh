package routes

import (
	"net/http"

	"github.com/gin-gonic/gin"
	openapidocs "halaqoh-api/docs"
)

func registerSwagger(engine *gin.Engine) {
	engine.GET("/swagger/openapi.yaml", func(c *gin.Context) {
		content, err := openapidocs.OpenAPI.ReadFile("openapi.yaml")
		if err != nil {
			c.String(http.StatusInternalServerError, "OpenAPI specification unavailable")
			return
		}
		c.Data(http.StatusOK, "application/yaml; charset=utf-8", content)
	})
	engine.GET("/swagger/index.html", func(c *gin.Context) {
		c.Data(http.StatusOK, "text/html; charset=utf-8", []byte(swaggerHTML))
	})
}

const swaggerHTML = `<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Halaqoh API — Swagger UI</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist/swagger-ui.css">
  <style>html{box-sizing:border-box;overflow-y:scroll}*,*:before,*:after{box-sizing:inherit}body{margin:0;background:#fafafa}</style>
</head>
<body>
  <div id="swagger-ui"></div>
  <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist/swagger-ui-bundle.js"></script>
  <script>
    window.onload = () => SwaggerUIBundle({
      url: "/swagger/openapi.yaml",
      dom_id: "#swagger-ui",
      deepLinking: true,
      persistAuthorization: true,
      displayRequestDuration: true,
      presets: [SwaggerUIBundle.presets.apis]
    });
  </script>
</body>
</html>`
