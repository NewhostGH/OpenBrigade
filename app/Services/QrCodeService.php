<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Services;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * Renders arbitrary payloads as QR codes.
 *
 * SVG output is preferred: it is resolution-independent, embeds inline without a
 * separate image request, and needs no gd/imagick extension. The single source
 * of the encoding parameters (size, margin, error-correction level) lives here so
 * every QR code across the app looks identical.
 */
class QrCodeService implements ServiceInterface
{
    private const SIZE = 256;

    private const MARGIN = 8;

    /** Render the payload as a standalone SVG document string. */
    public function svg(string $data): string
    {
        return (new SvgWriter)
            ->write($this->qrCode($data), null, null, [
                // Inline embedding in a Blade view: strip the XML prolog.
                SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
            ])
            ->getString();
    }

    /** Render the payload as a `data:` URI suitable for an <img src> attribute. */
    public function svgDataUri(string $data): string
    {
        return (new SvgWriter)
            ->write($this->qrCode($data))
            ->getDataUri();
    }

    /** PNG bytes, for e-mails (mail clients do not show SVG or data: images). */
    public function png(string $data): string
    {
        return (new PngWriter)->write($this->qrCode($data))->getString();
    }

    private function qrCode(string $data): QrCode
    {
        return new QrCode(
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: self::SIZE,
            margin: self::MARGIN,
        );
    }
}
