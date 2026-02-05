/**
 * Student view controller for assignfeedback_annotatepdf.
 *
 * MBS-7291: Provides read-only viewing of annotated PDF feedback.
 *
 * @module     assignfeedback_annotatepdf/student_view
 * @copyright  2025 ISB Bayern
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import * as Ajax from 'core/ajax';
import Notification from 'core/notification';
import Log from 'core/log';

/**
 * StudentView class for read-only annotation viewing.
 */
class StudentView {
    /**
     * Constructor.
     *
     * @param {Object} config Configuration object
     */
    constructor(config) {
        this.config = config;
        this.currentPage = 1;
        this.totalPages = config.numpages || 1;
        this.annotations = [];
        this.pdfDoc = null;
        this.container = document.getElementById(config.containerid);

        if (!this.container) {
            Log.error('Student view container not found: ' + config.containerid);
            return;
        }
    }

    /**
     * Initialize the student view.
     */
    async init() {
        try {
            this.bindEvents();
            await this.loadPdf();
            await this.loadAnnotations();
            await this.renderPage(1);
        } catch (error) {
            Log.error('Failed to initialize student view:', error);
            Notification.exception(error);
        }
    }

    /**
     * Bind event listeners.
     */
    bindEvents() {
        // Page navigation.
        const prevBtn = this.container.querySelector('[data-action="prev-page"]');
        const nextBtn = this.container.querySelector('[data-action="next-page"]');

        if (prevBtn) {
            prevBtn.addEventListener('click', () => this.previousPage());
        }
        if (nextBtn) {
            nextBtn.addEventListener('click', () => this.nextPage());
        }

        // Keyboard navigation.
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                this.previousPage();
            } else if (e.key === 'ArrowRight') {
                this.nextPage();
            }
        });
    }

    /**
     * Load the PDF document.
     */
    async loadPdf() {
        if (!this.config.pdfurl) {
            Log.warn('No PDF URL provided');
            return;
        }

        try {
            // Use pdfannotate's PDF loading if available.
            if (window.pdfjsLib) {
                this.pdfDoc = await window.pdfjsLib.getDocument(this.config.pdfurl).promise;
                this.totalPages = this.pdfDoc.numPages;
                this.updatePageIndicator();
            } else {
                // Fall back to local_pdfannotate module.
                const PdfLoader = await import('local_pdfannotate/pdfloader');
                this.pdfDoc = await PdfLoader.loadDocument(this.config.pdfurl);
                this.totalPages = this.pdfDoc.numPages;
                this.updatePageIndicator();
            }
        } catch (error) {
            Log.error('Failed to load PDF:', error);
            throw error;
        }
    }

    /**
     * Load annotations from the server.
     */
    async loadAnnotations() {
        try {
            const response = await Ajax.call([{
                methodname: 'assignfeedback_annotatepdf_get_annotations',
                args: {
                    assignmentid: this.config.assignmentid,
                    userid: this.config.userid,
                    attemptnumber: this.config.attemptnumber
                }
            }])[0];

            if (response && response.annotations) {
                this.annotations = JSON.parse(response.annotations);
            }
        } catch (error) {
            Log.error('Failed to load annotations:', error);
            // Non-fatal, continue without annotations.
        }
    }

    /**
     * Render a specific page.
     *
     * @param {Number} pageNum Page number to render
     */
    async renderPage(pageNum) {
        if (!this.pdfDoc) {
            return;
        }

        if (pageNum < 1 || pageNum > this.totalPages) {
            return;
        }

        try {
            const page = await this.pdfDoc.getPage(pageNum);
            const scale = 1.5;
            const viewport = page.getViewport({scale});

            // Get canvases.
            const pdfCanvas = this.container.querySelector(`#pdf-canvas-${this.config.instanceid}`);
            const annotationCanvas = this.container.querySelector(`#annotation-canvas-${this.config.instanceid}`);

            if (!pdfCanvas || !annotationCanvas) {
                Log.error('Canvas elements not found');
                return;
            }

            // Set canvas dimensions.
            pdfCanvas.width = viewport.width;
            pdfCanvas.height = viewport.height;
            annotationCanvas.width = viewport.width;
            annotationCanvas.height = viewport.height;

            // Position annotation canvas over PDF canvas.
            annotationCanvas.style.position = 'absolute';
            annotationCanvas.style.left = pdfCanvas.offsetLeft + 'px';
            annotationCanvas.style.top = pdfCanvas.offsetTop + 'px';
            annotationCanvas.style.pointerEvents = 'none';

            // Render PDF page.
            const pdfContext = pdfCanvas.getContext('2d');
            await page.render({
                canvasContext: pdfContext,
                viewport: viewport
            }).promise;

            // Render annotations for this page.
            this.renderAnnotations(pageNum, annotationCanvas, scale);

            this.currentPage = pageNum;
            this.updatePageIndicator();
        } catch (error) {
            Log.error('Failed to render page:', error);
        }
    }

    /**
     * Render annotations on the annotation canvas.
     *
     * @param {Number} pageNum Page number
     * @param {HTMLCanvasElement} canvas Annotation canvas
     * @param {Number} scale Current scale factor
     */
    renderAnnotations(pageNum, canvas, scale) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const pageAnnotations = this.annotations.filter(a => a.page === pageNum);

        for (const annotation of pageAnnotations) {
            this.renderAnnotation(ctx, annotation, scale);
        }
    }

    /**
     * Render a single annotation.
     *
     * @param {CanvasRenderingContext2D} ctx Canvas context
     * @param {Object} annotation Annotation data
     * @param {Number} scale Scale factor
     */
    renderAnnotation(ctx, annotation, scale) {
        ctx.save();

        const x = annotation.x * scale;
        const y = annotation.y * scale;
        const width = (annotation.width || 0) * scale;
        const height = (annotation.height || 0) * scale;
        const color = annotation.color || '#FFFF00';

        switch (annotation.type) {
            case 'highlight':
                ctx.fillStyle = this.hexToRgba(color, 0.3);
                ctx.fillRect(x, y, width, height);
                break;

            case 'freehand':
                if (annotation.path && annotation.path.length > 0) {
                    ctx.strokeStyle = color;
                    ctx.lineWidth = (annotation.strokewidth || 2) * scale;
                    ctx.lineCap = 'round';
                    ctx.lineJoin = 'round';
                    ctx.beginPath();
                    const firstPoint = annotation.path[0];
                    ctx.moveTo(firstPoint.x * scale, firstPoint.y * scale);
                    for (let i = 1; i < annotation.path.length; i++) {
                        const point = annotation.path[i];
                        ctx.lineTo(point.x * scale, point.y * scale);
                    }
                    ctx.stroke();
                }
                break;

            case 'text':
                ctx.fillStyle = color;
                ctx.font = `${(annotation.fontsize || 14) * scale}px sans-serif`;
                ctx.fillText(annotation.content || '', x, y);
                break;

            case 'rectangle':
                ctx.strokeStyle = color;
                ctx.lineWidth = (annotation.strokewidth || 2) * scale;
                ctx.strokeRect(x, y, width, height);
                break;

            case 'oval':
                ctx.strokeStyle = color;
                ctx.lineWidth = (annotation.strokewidth || 2) * scale;
                ctx.beginPath();
                ctx.ellipse(
                    x + width / 2,
                    y + height / 2,
                    width / 2,
                    height / 2,
                    0, 0, 2 * Math.PI
                );
                ctx.stroke();
                break;

            case 'arrow': {
                const endX = annotation.endx * scale;
                const endY = annotation.endy * scale;
                ctx.strokeStyle = color;
                ctx.fillStyle = color;
                ctx.lineWidth = (annotation.strokewidth || 2) * scale;

                // Draw line.
                ctx.beginPath();
                ctx.moveTo(x, y);
                ctx.lineTo(endX, endY);
                ctx.stroke();

                // Draw arrowhead.
                const angle = Math.atan2(endY - y, endX - x);
                const headLength = 10 * scale;
                ctx.beginPath();
                ctx.moveTo(endX, endY);
                ctx.lineTo(
                    endX - headLength * Math.cos(angle - Math.PI / 6),
                    endY - headLength * Math.sin(angle - Math.PI / 6)
                );
                ctx.lineTo(
                    endX - headLength * Math.cos(angle + Math.PI / 6),
                    endY - headLength * Math.sin(angle + Math.PI / 6)
                );
                ctx.closePath();
                ctx.fill();
                break;
            }

            case 'stamp': {
                // For stamps, render as image if available.
                if (annotation.stampurl) {
                    const img = new Image();
                    img.onload = () => {
                        ctx.drawImage(img, x, y, width, height);
                    };
                    img.src = annotation.stampurl;
                }
                break;
            }
        }

        ctx.restore();
    }

    /**
     * Convert hex color to rgba.
     *
     * @param {String} hex Hex color
     * @param {Number} alpha Alpha value
     * @returns {String} RGBA color string
     */
    hexToRgba(hex, alpha) {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    /**
     * Go to previous page.
     */
    previousPage() {
        if (this.currentPage > 1) {
            this.renderPage(this.currentPage - 1);
        }
    }

    /**
     * Go to next page.
     */
    nextPage() {
        if (this.currentPage < this.totalPages) {
            this.renderPage(this.currentPage + 1);
        }
    }

    /**
     * Update the page indicator display.
     */
    updatePageIndicator() {
        const currentSpan = this.container.querySelector('[data-region="current-page"]');
        const totalSpan = this.container.querySelector('[data-region="total-pages"]');

        if (currentSpan) {
            currentSpan.textContent = this.currentPage;
        }
        if (totalSpan) {
            totalSpan.textContent = this.totalPages;
        }

        // Update button states.
        const prevBtn = this.container.querySelector('[data-action="prev-page"]');
        const nextBtn = this.container.querySelector('[data-action="next-page"]');

        if (prevBtn) {
            prevBtn.disabled = this.currentPage <= 1;
        }
        if (nextBtn) {
            nextBtn.disabled = this.currentPage >= this.totalPages;
        }
    }
}

/**
 * Initialize the student view.
 *
 * @param {Object} config Configuration object
 */
export const init = async(config) => {
    const view = new StudentView(config);
    await view.init();
    return view;
};

export default {
    init
};
