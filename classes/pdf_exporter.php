<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace assignfeedback_annotatepdf;

defined('MOODLE_INTERNAL') || die();

use context;
use stored_file;

/**
 * Export annotated PDF with burned-in annotations.
 *
 * MBS-7291: Creates a PDF with annotations permanently rendered.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pdf_exporter {

    /** @var context The context for file operations. */
    private context $context;

    /** @var int The feedback record ID. */
    private int $feedbackid;

    /** @var pdf_manager PDF manager instance. */
    private pdf_manager $pdfmanager;

    /** @var annotation_manager Annotation manager instance. */
    private annotation_manager $annotationmanager;

    /**
     * Constructor.
     *
     * @param context $context The context for file operations.
     * @param int $feedbackid The feedback record ID.
     */
    public function __construct(context $context, int $feedbackid) {
        $this->context = $context;
        $this->feedbackid = $feedbackid;
        $this->pdfmanager = new pdf_manager($context);
        $this->annotationmanager = new annotation_manager();
    }

    /**
     * Export PDF with annotations burned in.
     *
     * Uses Gotenberg to overlay annotations onto the source PDF.
     *
     * @return stored_file|null The annotated PDF file or null on failure.
     */
    public function export(): ?stored_file {
        global $DB;

        // Get feedback record.
        $feedback = $DB->get_record('assignfeedback_annotatepdf', ['id' => $this->feedbackid], '*', MUST_EXIST);

        // Get source PDF.
        $sourcepdf = $this->pdfmanager->get_combined_pdf($feedback->grade);

        if (!$sourcepdf) {
            throw new \moodle_exception('nosourcepdf', 'assignfeedback_annotatepdf');
        }

        // Get all annotations.
        $annotations = $this->annotationmanager->get_all_annotations_for_feedback($this->feedbackid);

        if (empty($annotations)) {
            // No annotations, just copy source PDF as annotated.
            return $this->store_copy_as_annotated($sourcepdf, $feedback->grade);
        }

        // Group annotations by page.
        $pageAnnotations = [];
        foreach ($annotations as $annotation) {
            $pageno = $annotation->pageno;
            if (!isset($pageAnnotations[$pageno])) {
                $pageAnnotations[$pageno] = [];
            }
            $pageAnnotations[$pageno][] = $annotation;
        }

        // Generate HTML overlays for each page with annotations.
        $overlays = $this->generate_annotation_overlays($pageAnnotations, $feedback->numpages);

        // Check if Gotenberg is available for merging.
        if ($this->pdfmanager->is_converter_available()) {
            // Use Gotenberg to merge source PDF with annotation overlays.
            $mergedpdf = $this->merge_with_gotenberg($sourcepdf, $overlays);
            if ($mergedpdf) {
                return $this->store_annotated_pdf_content($mergedpdf, $feedback->grade);
            }
        }

        // Fallback: Just store the source PDF (annotations won't be burned in).
        return $this->store_copy_as_annotated($sourcepdf, $feedback->grade);
    }

    /**
     * Generate HTML overlays for annotations.
     *
     * @param array $pageAnnotations Annotations grouped by page number.
     * @param int $totalPages Total number of pages.
     * @return array HTML content per page.
     */
    private function generate_annotation_overlays(array $pageAnnotations, int $totalPages): array {
        $overlays = [];

        for ($page = 1; $page <= $totalPages; $page++) {
            if (isset($pageAnnotations[$page])) {
                $overlays[$page] = $this->render_annotations_as_html($pageAnnotations[$page]);
            } else {
                $overlays[$page] = '';
            }
        }

        return $overlays;
    }

    /**
     * Render annotations as HTML/SVG for overlay.
     *
     * @param array $annotations Array of annotation records.
     * @return string HTML content.
     */
    private function render_annotations_as_html(array $annotations): string {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100%" height="100%" ' .
               'style="position:absolute;top:0;left:0;pointer-events:none;">';

        foreach ($annotations as $annotation) {
            $data = json_decode($annotation->annotationjson, true);
            if ($data) {
                $svg .= $this->render_annotation_svg(
                    $annotation->type,
                    $data,
                    $annotation->color
                );
            }
        }

        $svg .= '</svg>';

        return '<!DOCTYPE html><html><head><style>body{margin:0;padding:0;}</style></head>' .
               '<body>' . $svg . '</body></html>';
    }

    /**
     * Render a single annotation as SVG.
     *
     * @param string $type Annotation type.
     * @param array $data Annotation data.
     * @param string|null $color Annotation color.
     * @return string SVG element.
     */
    private function render_annotation_svg(string $type, array $data, ?string $color): string {
        $color = $color ?? '#FF0000';
        $opacity = $data['opacity'] ?? 1.0;
        $strokeWidth = $data['strokeWidth'] ?? 3;

        switch ($type) {
            case 'path':
            case 'freehand':
                return $this->render_freehand_svg($data, $color, $opacity, $strokeWidth);

            case 'highlight':
                return $this->render_highlight_svg($data, $color, $opacity);

            case 'text':
                return $this->render_text_svg($data, $color, $opacity);

            case 'arrow':
                return $this->render_arrow_svg($data, $color, $opacity, $strokeWidth);

            case 'rectangle':
                return $this->render_rectangle_svg($data, $color, $opacity, $strokeWidth);

            case 'oval':
                return $this->render_oval_svg($data, $color, $opacity, $strokeWidth);

            case 'stamp':
                return $this->render_stamp_svg($data);

            default:
                return '';
        }
    }

    /**
     * Render freehand path as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @param int $strokeWidth Stroke width.
     * @return string SVG element.
     */
    private function render_freehand_svg(array $data, string $color, float $opacity, int $strokeWidth): string {
        $points = $data['points'] ?? [];
        if (count($points) < 2) {
            return '';
        }

        $d = 'M ' . $points[0]['x'] . ' ' . $points[0]['y'];
        for ($i = 1; $i < count($points); $i++) {
            $d .= ' L ' . $points[$i]['x'] . ' ' . $points[$i]['y'];
        }

        return sprintf(
            '<path d="%s" stroke="%s" stroke-width="%d" fill="none" opacity="%s" ' .
            'stroke-linecap="round" stroke-linejoin="round"/>',
            $d, htmlspecialchars($color), $strokeWidth, $opacity
        );
    }

    /**
     * Render highlight rectangles as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @return string SVG element.
     */
    private function render_highlight_svg(array $data, string $color, float $opacity): string {
        $rects = $data['rects'] ?? [];
        $svg = '';

        foreach ($rects as $rect) {
            $svg .= sprintf(
                '<rect x="%s" y="%s" width="%s" height="%s" fill="%s" opacity="%s"/>',
                $rect['x'], $rect['y'], $rect['width'], $rect['height'],
                htmlspecialchars($color), $opacity * 0.3
            );
        }

        return $svg;
    }

    /**
     * Render text annotation as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @return string SVG element.
     */
    private function render_text_svg(array $data, string $color, float $opacity): string {
        $text = htmlspecialchars($data['text'] ?? '', ENT_XML1);
        $fontSize = $data['fontSize'] ?? 14;
        $x = $data['x'] ?? 0;
        $y = $data['y'] ?? 0;

        return sprintf(
            '<text x="%s" y="%s" fill="%s" opacity="%s" font-size="%dpx" font-family="Arial, sans-serif">%s</text>',
            $x, $y, htmlspecialchars($color), $opacity, $fontSize, $text
        );
    }

    /**
     * Render arrow as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @param int $strokeWidth Stroke width.
     * @return string SVG element.
     */
    private function render_arrow_svg(array $data, string $color, float $opacity, int $strokeWidth): string {
        $x1 = $data['x1'] ?? 0;
        $y1 = $data['y1'] ?? 0;
        $x2 = $data['x2'] ?? 0;
        $y2 = $data['y2'] ?? 0;

        $angle = atan2($y2 - $y1, $x2 - $x1);
        $headLen = 15;

        $arrowHead1X = $x2 - $headLen * cos($angle - M_PI / 6);
        $arrowHead1Y = $y2 - $headLen * sin($angle - M_PI / 6);
        $arrowHead2X = $x2 - $headLen * cos($angle + M_PI / 6);
        $arrowHead2Y = $y2 - $headLen * sin($angle + M_PI / 6);

        return sprintf(
            '<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="%d" opacity="%s"/>' .
            '<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="%d" opacity="%s"/>' .
            '<line x1="%s" y1="%s" x2="%s" y2="%s" stroke="%s" stroke-width="%d" opacity="%s"/>',
            $x1, $y1, $x2, $y2, htmlspecialchars($color), $strokeWidth, $opacity,
            $x2, $y2, $arrowHead1X, $arrowHead1Y, htmlspecialchars($color), $strokeWidth, $opacity,
            $x2, $y2, $arrowHead2X, $arrowHead2Y, htmlspecialchars($color), $strokeWidth, $opacity
        );
    }

    /**
     * Render rectangle as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @param int $strokeWidth Stroke width.
     * @return string SVG element.
     */
    private function render_rectangle_svg(array $data, string $color, float $opacity, int $strokeWidth): string {
        $x = $data['x'] ?? 0;
        $y = $data['y'] ?? 0;
        $width = $data['width'] ?? 0;
        $height = $data['height'] ?? 0;

        return sprintf(
            '<rect x="%s" y="%s" width="%s" height="%s" stroke="%s" stroke-width="%d" fill="none" opacity="%s"/>',
            $x, $y, $width, $height, htmlspecialchars($color), $strokeWidth, $opacity
        );
    }

    /**
     * Render oval as SVG.
     *
     * @param array $data Annotation data.
     * @param string $color Color.
     * @param float $opacity Opacity.
     * @param int $strokeWidth Stroke width.
     * @return string SVG element.
     */
    private function render_oval_svg(array $data, string $color, float $opacity, int $strokeWidth): string {
        $cx = $data['cx'] ?? 0;
        $cy = $data['cy'] ?? 0;
        $rx = $data['rx'] ?? 0;
        $ry = $data['ry'] ?? 0;

        return sprintf(
            '<ellipse cx="%s" cy="%s" rx="%s" ry="%s" stroke="%s" stroke-width="%d" fill="none" opacity="%s"/>',
            $cx, $cy, $rx, $ry, htmlspecialchars($color), $strokeWidth, $opacity
        );
    }

    /**
     * Render stamp as SVG image reference.
     *
     * @param array $data Stamp data.
     * @return string SVG element.
     */
    private function render_stamp_svg(array $data): string {
        $stampId = $data['stampId'] ?? '';
        $x = $data['x'] ?? 0;
        $y = $data['y'] ?? 0;
        $width = $data['width'] ?? 48;
        $height = $data['height'] ?? 48;

        if (empty($stampId)) {
            return '';
        }

        // Get stamp URL.
        $stampmanager = new stamp_manager($this->context->id);
        $stamp = $stampmanager->get_stamp($stampId);

        if (!$stamp) {
            return '';
        }

        return sprintf(
            '<image x="%s" y="%s" width="%s" height="%s" href="%s"/>',
            $x, $y, $width, $height, htmlspecialchars($stamp['url'])
        );
    }

    /**
     * Merge PDF with annotation overlays using Gotenberg.
     *
     * @param stored_file $sourcepdf Source PDF file.
     * @param array $overlays HTML overlays per page.
     * @return string|null Merged PDF content or null on failure.
     */
    private function merge_with_gotenberg(stored_file $sourcepdf, array $overlays): ?string {
        // This is a placeholder for Gotenberg integration.
        // The actual implementation would use local_gotenberg to merge the PDF with overlays.
        // For now, return null to trigger the fallback.
        try {
            if (class_exists('\\local_gotenberg\\converter')) {
                $converter = new \local_gotenberg\converter();
                // TODO: Implement actual PDF merge with overlays.
                // return $converter->merge_pdf_with_html_overlays($sourcepdf, $overlays);
            }
        } catch (\Throwable $e) {
            debugging('Gotenberg merge failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }

        return null;
    }

    /**
     * Store a copy of the source PDF as the annotated PDF.
     *
     * @param stored_file $sourcepdf Source PDF file.
     * @param int $gradeid Grade ID.
     * @return stored_file|null Stored file or null on failure.
     */
    private function store_copy_as_annotated(stored_file $sourcepdf, int $gradeid): ?stored_file {
        return $this->store_annotated_pdf_content($sourcepdf->get_content(), $gradeid);
    }

    /**
     * Store annotated PDF content.
     *
     * @param string $content PDF content.
     * @param int $gradeid Grade ID.
     * @return stored_file|null Stored file or null on failure.
     */
    private function store_annotated_pdf_content(string $content, int $gradeid): ?stored_file {
        $filename = 'annotated_submission_' . $gradeid . '.pdf';
        $success = $this->pdfmanager->store_annotated_pdf($gradeid, $content, $filename);

        if ($success) {
            return $this->pdfmanager->get_annotated_pdf($gradeid);
        }

        return null;
    }
}
