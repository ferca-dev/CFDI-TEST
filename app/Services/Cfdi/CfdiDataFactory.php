<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use App\Data\Cfdi\CfdiData;
use App\Data\Cfdi\InvoiceData;
use App\Data\Cfdi\IssuerData;
use App\Data\Cfdi\LineItemData;
use App\Data\Cfdi\ReceiverData;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;
use JsonException;

final readonly class CfdiDataFactory
{
    public function __construct(private ValidationFactory $validator) {}

    /** @throws ValidationException */
    public function fromJson(string $json): CfdiData
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'json' => 'El JSON está mal formado.',
            ]);
        }

        if (! is_array($data)) {
            throw ValidationException::withMessages([
                'json' => 'La raíz del JSON debe ser un objeto.',
            ]);
        }

        /** @var array<string, mixed> $data */
        return $this->fromArray($data);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function fromArray(array $data): CfdiData
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validator->make(
            $data,
            $this->rules(),
            $this->messages(),
            $this->attributes(),
        )->validate();

        /** @var array<string, string> $invoice */
        $invoice = $validated['comprobante'];
        /** @var array<string, string> $issuer */
        $issuer = $validated['emisor'];
        /** @var array<string, string> $receiver */
        $receiver = $validated['receptor'];
        /** @var non-empty-list<array<string, string>> $rawItems */
        $rawItems = array_values($validated['conceptos']);

        $items = array_map(
            static fn (array $item): LineItemData => new LineItemData(
                $item['cantidad'],
                $item['claveUnidad'],
                $item['unidad'],
                $item['valorUnitario'],
                $item['claveProdServ'],
                $item['descripcion'],
                $item['objetoImp'],
                $item['iva'],
            ),
            $rawItems,
        );

        return new CfdiData(
            new InvoiceData(
                $invoice['version'],
                $invoice['tipoDeComprobante'],
                $invoice['exportacion'],
                $invoice['formaPago'],
                $invoice['metodoPago'],
                $invoice['tipoCambio'],
                $invoice['moneda'],
                $invoice['lugarExpedicion'],
                $invoice['serie'],
                $invoice['folio'],
            ),
            new IssuerData(
                $issuer['rfc'],
                $issuer['nombre'],
                $issuer['regimenFiscal'],
            ),
            new ReceiverData(
                $receiver['rfc'],
                $receiver['nombre'],
                $receiver['regimenFiscalReceptor'],
                $receiver['domicilioFiscalReceptor'],
                $receiver['usoCFDI'],
            ),
            $items,
        );
    }

    /** @return array<string, list<string>> */
    private function rules(): array
    {
        $decimal = 'regex:/^\d+(?:\.\d{1,6})?$/';

        return [
            'comprobante' => ['required', 'array'],
            'comprobante.version' => ['required', 'string', 'in:4.0'],
            'comprobante.tipoDeComprobante' => ['required', 'string', 'in:I'],
            'comprobante.exportacion' => ['required', 'string'],
            'comprobante.formaPago' => ['required', 'string'],
            'comprobante.metodoPago' => ['required', 'string'],
            'comprobante.tipoCambio' => ['required', 'string', $decimal, 'numeric', 'gt:0'],
            'comprobante.moneda' => ['required', 'string', 'in:MXN'],
            'comprobante.lugarExpedicion' => ['required', 'string', 'regex:/^\d{5}$/'],
            'comprobante.serie' => ['required', 'string', 'max:25'],
            'comprobante.folio' => ['required', 'string', 'max:40'],

            'emisor' => ['required', 'array'],
            'emisor.rfc' => ['required', 'string', 'regex:/^[A-Z&Ñ]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'emisor.nombre' => ['required', 'string', 'max:300', 'not_regex:/\|/'],
            'emisor.regimenFiscal' => ['required', 'string'],

            'receptor' => ['required', 'array'],
            'receptor.rfc' => ['required', 'string', 'regex:/^[A-Z&Ñ]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'receptor.nombre' => ['required', 'string', 'max:300', 'not_regex:/\|/'],
            'receptor.regimenFiscalReceptor' => ['required', 'string'],
            'receptor.domicilioFiscalReceptor' => ['required', 'string', 'regex:/^\d{5}$/'],
            'receptor.usoCFDI' => ['required', 'string'],

            'conceptos' => ['required', 'array', 'min:1'],
            'conceptos.*' => ['required', 'array'],
            'conceptos.*.cantidad' => ['required', 'string', $decimal, 'numeric', 'gt:0'],
            'conceptos.*.claveUnidad' => ['required', 'string'],
            'conceptos.*.unidad' => ['required', 'string', 'max:20'],
            'conceptos.*.valorUnitario' => ['required', 'string', $decimal, 'numeric', 'min:0'],
            'conceptos.*.claveProdServ' => ['required', 'string', 'regex:/^\d{8}$/'],
            'conceptos.*.descripcion' => ['required', 'string', 'max:1000', 'not_regex:/\|/'],
            'conceptos.*.objetoImp' => ['required', 'string', 'in:02'],
            'conceptos.*.iva' => ['required', 'string', $decimal, 'numeric', 'between:0,1'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'array' => 'El campo :attribute debe ser un objeto o una lista.',
            'string' => 'El campo :attribute debe ser una cadena.',
            'regex' => 'El campo :attribute tiene un formato no válido.',
            'not_regex' => 'El campo :attribute contiene caracteres no permitidos.',
            'numeric' => 'El campo :attribute debe contener un número.',
            'gt' => 'El campo :attribute debe ser mayor que :value.',
            'min.numeric' => 'El campo :attribute debe ser al menos :min.',
            'min.array' => 'El campo :attribute debe contener al menos un elemento.',
            'max.string' => 'El campo :attribute no debe exceder :max caracteres.',
            'between' => 'El campo :attribute debe estar entre :min y :max.',
            'in' => 'El valor de :attribute no es compatible con esta prueba.',
        ];
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return [
            'comprobante' => 'comprobante',
            'emisor' => 'emisor',
            'receptor' => 'receptor',
            'conceptos' => 'conceptos',
            'conceptos.*' => 'concepto :position',
            'conceptos.*.cantidad' => 'cantidad del concepto :position',
            'conceptos.*.valorUnitario' => 'valor unitario del concepto :position',
            'conceptos.*.claveProdServ' => 'clave de producto o servicio del concepto :position',
            'conceptos.*.objetoImp' => 'objeto de impuesto del concepto :position',
            'conceptos.*.iva' => 'IVA del concepto :position',
        ];
    }
}
