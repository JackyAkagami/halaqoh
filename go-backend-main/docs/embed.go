package docs

import "embed"

// OpenAPI contains the API specification embedded into the server binary.
//
//go:embed openapi.yaml
var OpenAPI embed.FS
