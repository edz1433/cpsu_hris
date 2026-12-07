<?php

namespace App\Support;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\Type\PdfDictionary;
use setasign\Fpdi\PdfParser\Type\PdfIndirectObjectReference;
use setasign\Fpdi\PdfParser\Type\PdfName;
use setasign\Fpdi\PdfParser\Type\PdfStream;
use setasign\Fpdi\PdfParser\Type\PdfType;

/**
 * FPDI that writes each distinct image once.
 *
 * FPDI copies the objects of every imported page separately, so a header or
 * a signature that appears on 1000 pages is stored 1000 times. Here an image
 * already written (same bytes, same mask) is referenced again instead.
 */
class DedupFpdi extends Fpdi
{
    /** Image fingerprint => object number in the output. */
    private array $imageObjects = [];

    protected function writePdfType(PdfType $value)
    {
        if ($value instanceof PdfIndirectObjectReference
            && !isset($this->objectMap[$this->currentReaderId][$value->value])) {
            $key = $this->imageKey($value->value);

            if ($key !== null && isset($this->imageObjects[$key])) {
                $this->objectMap[$this->currentReaderId][$value->value] = $this->imageObjects[$key];
                $this->_put($this->imageObjects[$key] . ' 0 R ', false);
                return;
            }

            parent::writePdfType($value);

            if ($key !== null) {
                $this->imageObjects[$key] = $this->objectMap[$this->currentReaderId][$value->value];
            }
            return;
        }

        parent::writePdfType($value);
    }

    /**
     * A fingerprint of an image XObject (its dictionary, bytes and soft mask),
     * or null for anything else.
     */
    private function imageKey(int $objectNumber, int $depth = 0): ?string
    {
        try {
            $object = $this->getPdfReader($this->currentReaderId)->getParser()->getIndirectObject($objectNumber);
        } catch (\Throwable $e) {
            return null;
        }

        $stream = $object->value;
        if (!$stream instanceof PdfStream || !$stream->value instanceof PdfDictionary) {
            return null;
        }

        $dict = $stream->value->value;
        $subtype = $dict['Subtype'] ?? null;
        if (!$subtype instanceof PdfName || $subtype->value !== 'Image') {
            return null;
        }

        $parts = [];
        foreach ($dict as $name => $entry) {
            if ($entry instanceof PdfIndirectObjectReference) {
                // A soft mask is itself an image: compare its content, not its number.
                $parts[$name] = $depth === 0 && $name === 'SMask'
                    ? $this->imageKey($entry->value, 1)
                    : null;
                if ($parts[$name] === null) {
                    return null; // some other reference: leave it to FPDI
                }
            } else {
                $parts[$name] = serialize($entry);
            }
        }
        ksort($parts);

        return md5(serialize($parts)) . md5($stream->getStream()) . strlen($stream->getStream());
    }
}
