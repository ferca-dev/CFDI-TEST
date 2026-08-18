<?php

declare(strict_types=1);

namespace App\Services\Cfdi;

use App\Data\Cfdi\CfdiCalculation;
use App\Data\Cfdi\CfdiData;
use App\Data\Cfdi\CfdiGenerationContext;
use App\Exceptions\CfdiException;
use DOMDocument;
use DOMElement;

final class CfdiXmlGenerator
{
    public const string CFDI_NAMESPACE = 'http://www.sat.gob.mx/cfd/4';

    public const string XSI_NAMESPACE = 'http://www.w3.org/2001/XMLSchema-instance';

    public const string XSD_URL = 'http://www.sat.gob.mx/sitio_internet/cfd/4/cfdv40.xsd';

    private const string XMLNS_NAMESPACE = 'http://www.w3.org/2000/xmlns/';

    public function generate(
        CfdiData $data,
        CfdiCalculation $calculation,
        CfdiGenerationContext $context,
    ): DOMDocument {
        if (count($data->items) !== count($calculation->lineItems)) {
            throw new CfdiException('Los cálculos no corresponden con los conceptos de entrada.');
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;
        $document->preserveWhiteSpace = false;

        $root = $document->createElementNS(self::CFDI_NAMESPACE, 'cfdi:Comprobante');
        $document->appendChild($root);
        $root->setAttributeNS(self::XMLNS_NAMESPACE, 'xmlns:xsi', self::XSI_NAMESPACE);
        $root->setAttributeNS(
            self::XSI_NAMESPACE,
            'xsi:schemaLocation',
            self::CFDI_NAMESPACE.' '.self::XSD_URL,
        );

        $invoice = $data->invoice;
        $this->setAttributes($root, [
            'Version' => $invoice->version,
            'Serie' => $invoice->series,
            'Folio' => $invoice->folio,
            'Fecha' => $context->issueDate->format('Y-m-d\TH:i:s'),
            'Sello' => $context->seal,
            'FormaPago' => $invoice->paymentForm,
            'NoCertificado' => $context->certificateNumber,
            'Certificado' => $context->certificate,
            'SubTotal' => DecimalFormatter::currency($calculation->subtotal),
            'Moneda' => $invoice->currency,
            'TipoCambio' => $invoice->exchangeRate,
            'Total' => DecimalFormatter::currency($calculation->total),
            'TipoDeComprobante' => $invoice->documentType,
            'Exportacion' => $invoice->exportCode,
            'MetodoPago' => $invoice->paymentMethod,
            'LugarExpedicion' => $invoice->issuePostalCode,
        ]);

        $issuer = $this->appendElement($document, $root, 'Emisor');
        $this->setAttributes($issuer, [
            'Rfc' => $data->issuer->taxId,
            'Nombre' => $data->issuer->name,
            'RegimenFiscal' => $data->issuer->taxRegime,
        ]);

        $receiver = $this->appendElement($document, $root, 'Receptor');
        $this->setAttributes($receiver, [
            'Rfc' => $data->receiver->taxId,
            'Nombre' => $data->receiver->name,
            'DomicilioFiscalReceptor' => $data->receiver->fiscalPostalCode,
            'RegimenFiscalReceptor' => $data->receiver->taxRegime,
            'UsoCFDI' => $data->receiver->cfdiUse,
        ]);

        $items = $this->appendElement($document, $root, 'Conceptos');
        foreach ($data->items as $index => $itemData) {
            $itemCalculation = $calculation->lineItems[$index];
            $item = $this->appendElement($document, $items, 'Concepto');
            $this->setAttributes($item, [
                'ClaveProdServ' => $itemData->productServiceCode,
                'Cantidad' => $itemData->quantity,
                'ClaveUnidad' => $itemData->unitCode,
                'Unidad' => $itemData->unitName,
                'Descripcion' => $itemData->description,
                'ValorUnitario' => $itemData->unitPrice,
                'Importe' => DecimalFormatter::currency($itemCalculation->amount),
                'ObjetoImp' => $itemData->taxObjectCode,
            ]);

            $itemTaxes = $this->appendElement($document, $item, 'Impuestos');
            $itemTransfers = $this->appendElement($document, $itemTaxes, 'Traslados');
            $itemTransfer = $this->appendElement($document, $itemTransfers, 'Traslado');
            $this->setAttributes($itemTransfer, [
                'Base' => DecimalFormatter::currency($itemCalculation->taxBase),
                'Impuesto' => '002',
                'TipoFactor' => 'Tasa',
                'TasaOCuota' => DecimalFormatter::rate($itemData->vatRate),
                'Importe' => DecimalFormatter::sixDecimals($itemCalculation->vatAmount),
            ]);
        }

        $taxes = $this->appendElement($document, $root, 'Impuestos');
        $taxes->setAttribute(
            'TotalImpuestosTrasladados',
            DecimalFormatter::currency($calculation->transferredTaxTotal),
        );
        $taxTransfers = $this->appendElement($document, $taxes, 'Traslados');
        foreach ($calculation->taxTransfers as $transfer) {
            $taxTransfer = $this->appendElement($document, $taxTransfers, 'Traslado');
            $this->setAttributes($taxTransfer, [
                'Base' => DecimalFormatter::currency($transfer->base),
                'Impuesto' => $transfer->taxCode,
                'TipoFactor' => $transfer->factorType,
                'TasaOCuota' => DecimalFormatter::sixDecimals($transfer->rate),
                'Importe' => DecimalFormatter::currency($transfer->amount),
            ]);
        }

        return $document;
    }

    private function appendElement(DOMDocument $document, DOMElement $parent, string $localName): DOMElement
    {
        $element = $document->createElementNS(self::CFDI_NAMESPACE, 'cfdi:'.$localName);
        $parent->appendChild($element);

        return $element;
    }

    /** @param array<string, string> $attributes */
    private function setAttributes(DOMElement $element, array $attributes): void
    {
        foreach ($attributes as $name => $value) {
            $element->setAttribute($name, $value);
        }
    }
}
