Ejecución en orden:

```bash
composer install
test -f .env || cp .env.example .env
php artisan key:generate
php artisan cfdi:schemas --force
php artisan cfdi:generate
composer check
```



Actualiza los esquemas XSD del SAT:

```bash
php artisan cfdi:schemas --force
```

Ejemplo de salida (los hashes pueden cambiar cuando el SAT actualiza los esquemas):

```text
+-------------+------------------------------------------------------------------+-----------------------------------------------------------------------+
| Archivo     | SHA-256                                                          | Fuente oficial                                                        |
+-------------+------------------------------------------------------------------+-----------------------------------------------------------------------+
| cfdv40.xsd  | 2489b5b535f5cbc6a6c2db6132620de1833f85372512d01deea62880e700e276 | https://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd                |
| catCFDI.xsd | 6c58936cb77576f839a4d7915953ceaf252b9eb9319f9458fe5bb67ae2bb0bb1 | https://www.sat.gob.mx/sitio_internet/cfd/catalogos/catCFDI.xsd       |
| tdCFDI.xsd  | b3b81fe4017b95d5477f23a32f47e8b0571683cfddfff1330508c75e02b504cd | https://www.sat.gob.mx/sitio_internet/cfd/tipoDatos/tdCFDI/tdCFDI.xsd |
+-------------+------------------------------------------------------------------+-----------------------------------------------------------------------+

INFO  Esquemas del SAT disponibles localmente.
```

Genera y valida el XML CFDI:

```bash
php artisan cfdi:generate
```

Ejemplo de salida:

```text
INFO  XML generado: cfdi/output/cfdi.xml.

+----------+---------+------------+
| Concepto | Importe | IVA        |
+----------+---------+------------+
| 1        | 2296.26 | 367.401600 |
| 2        | 5567.40 | 890.784000 |
| 3        | 162.80  | 26.048000  |
+----------+---------+------------+
Subtotal: 8026.46
IVA trasladado: 1284.23
Total: 9310.69

INFO  Validación XSD: VÁLIDO.
```
