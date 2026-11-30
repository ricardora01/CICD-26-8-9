# Equipo 2 - Cotizador de envíos

API pública que calcula el costo de enviar de 1 a 5 paquetes según la zona
de destino y el tipo de servicio. No usa base de datos, no requiere
autenticación y no maneja datos personales ni credenciales.

## Endpoint

```
POST /api/equipo-2/cotizar-envio
Content-Type: application/json
```

## Qué recibe

| Campo | Tipo | Obligatorio | Regla |
|---|---|---|---|
| `zona` | texto | Sí | `local`, `regional`, `nacional` o `extendida` |
| `servicio` | texto | Sí | `estandar`, `express` o `dia_siguiente` |
| `paquetes` | lista | Sí | De 1 a 5 paquetes |
| `paquetes[].peso_kg` | número | Sí | De 0.1 a 70 |
| `paquetes[].largo_cm` | número | Sí | De 1 a 150 |
| `paquetes[].ancho_cm` | número | Sí | De 1 a 150 |
| `paquetes[].alto_cm` | número | Sí | De 1 a 150 |
| `cupon` | texto | No | 4 a 12 letras MAYÚSCULAS o números; debe existir |

Cada paquete solo acepta esos cuatro campos; cualquier campo adicional dentro
de un paquete se rechaza. Los campos adicionales fuera de `paquetes` se ignoran.

## Qué operaciones realiza

1. **Peso volumétrico** = largo × ancho × alto ÷ 5000 (2 decimales).
2. **Peso cobrable** = el mayor entre el peso real y el volumétrico.
3. **Costo por paquete** = peso cobrable × tarifa de la zona × multiplicador del servicio.

   | Zona | Tarifa por kg |
   |---|---|
   | local | $15.00 |
   | regional | $25.00 |
   | nacional | $40.00 |
   | extendida | $60.00 |

   | Servicio | Multiplicador |
   |---|---|
   | estandar | × 1.0 |
   | express | × 1.5 |
   | dia_siguiente | × 2.0 |

4. **Subtotal** = suma de los costos de todos los paquetes.
5. **Descuento**: el cupón `ENVIO10` da 10% sobre el subtotal.
6. **IVA** = 16% sobre (subtotal − descuento).
7. **Total** = subtotal − descuento + IVA.

Todos los montos se calculan internamente en centavos enteros para evitar
errores de redondeo.

### Reglas de negocio (se rechazan con `REGLA_NEGOCIO`)

- El servicio `dia_siguiente` **no está disponible** para la zona `extendida`.
- El servicio `express` **no acepta** paquetes con más de **30 kg cobrables**
  (exactamente 30 sí se acepta). Ojo: un paquete ligero pero muy grande puede
  superar los 30 kg por su peso volumétrico.
- Un cupón con formato correcto pero que no existe se rechaza.

## Qué responde

### Éxito - 200

```json
{
  "success": true,
  "data": {
    "zona": "local",
    "servicio": "estandar",
    "paquetes": [
      {
        "indice": 1,
        "peso_real_kg": 2.0,
        "peso_volumetrico_kg": 1.2,
        "peso_cobrable_kg": 2.0,
        "costo": 30.0
      }
    ],
    "subtotal": 30.0,
    "cupon": null,
    "descuento_porcentaje": 0,
    "descuento": 0.0,
    "iva": 4.8,
    "total": 34.8,
    "moneda": "MXN"
  }
}
```

### Error de validación - 422

Faltan campos, tipo incorrecto, formato no permitido o valor fuera de rango.

```json
{
  "success": false,
  "error": {
    "codigo": "VALIDACION",
    "mensaje": "Los datos enviados no son válidos.",
    "detalles": {
      "zona": ["El campo zona es obligatorio."]
    }
  }
}
```

### Error de regla de negocio - 422

```json
{
  "success": false,
  "error": {
    "codigo": "REGLA_NEGOCIO",
    "mensaje": "El servicio dia_siguiente no está disponible para la zona extendida."
  }
}
```

### Error inesperado - 500

```json
{
  "success": false,
  "error": {
    "codigo": "ERROR_INTERNO",
    "mensaje": "No fue posible procesar la cotización."
  }
}
```

El detalle técnico se registra en el log del servidor; nunca se envía al cliente.

## Ejemplo con curl

```bash
curl -X POST https://<servidor>/api/equipo-2/cotizar-envio \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"zona":"nacional","servicio":"express","paquetes":[{"peso_kg":3,"largo_cm":40,"ancho_cm":30,"alto_cm":20}],"cupon":"ENVIO10"}'
```

## Archivos

| Archivo | Propósito |
|---|---|
| `app/Services/Equipo2/CotizadorEnvios.php` | Lógica de negocio (sin HTTP) |
| `app/Services/Equipo2/ReglaNegocioException.php` | Error de regla de negocio |
| `app/Http/Requests/Equipo2CotizarEnvioRequest.php` | Validaciones de la solicitud |
| `app/Http/Controllers/Equipo2Controller.php` | Controlador de la API |
| `tests/Unit/Equipo2LogicaTest.php` | Pruebas unitarias (compartido) |
| `tests/Feature/Equipo2ApiTest.php` | Pruebas de la API (compartido) |
