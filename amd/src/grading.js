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

/**
 * Grading integration for assignfeedback_annotatepdf.
 *
 * MBS-7291: Main grading controller for PDF annotation feedback.
 *
 * @module     assignfeedback_annotatepdf/grading
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'jquery',
    'core/ajax',
    'core/notification',
    'core/str',
    'assignfeedback_annotatepdf/quick_comments'
], function($, Ajax, Notification, Str, QuickComments) {

    /**
     * Grading controller constructor.
     *
     * @class
     * @param {Object} config Configuration object
     */
    function GradingController(config) {
        this.config = config;
        this.quickComments = null;
        this.saveTimer = null;
        this.dirty = false;
        this.lastSavedState = null;
        this.currentPage = 1;
        this.annotations = {};
        this.currentTool = 'pen';
        this.currentColor = '#FF0000';
        this.currentStamp = null;

        this.init();
    }

    /**
     * Initialize the grading controller.
     */
    GradingController.prototype.init = function() {
        // Initialize container reference.
        this.$container = $('#annotatepdf-container-' + this.config.instanceId);

        if (!this.$container.length) {
            return;
        }

        // Bind event handlers.
        this.bindEvents();

        // Initialize quick comments.
        this.quickComments = new QuickComments(
            this.config.contextId,
            this.$container.find('[data-region="quickcomments"]'),
            this
        );

        // Load existing annotations.
        this.loadAnnotations();

        // Set up autosave.
        this.setupAutosave();

        // Set up keyboard shortcuts.
        this.setupKeyboardShortcuts();
    };

    /**
     * Bind event handlers.
     */
    GradingController.prototype.bindEvents = function() {
        var self = this;

        // Tool selection.
        this.$container.on('click', '.tool-btn', function(e) {
            e.preventDefault();
            var tool = $(this).data('tool');
            self.selectTool(tool);
        });

        // Color selection.
        this.$container.on('click', '.color-btn', function(e) {
            e.preventDefault();
            var color = $(this).data('color');
            self.selectColor(color);
        });

        // Stamp selection.
        this.$container.on('click', '.stamp-item', function(e) {
            e.preventDefault();
            var stampId = $(this).data('stamp-id');
            self.selectStamp(stampId);
        });

        // Page navigation.
        this.$container.on('click', '[data-action="prev-page"]', function() {
            self.navigatePage(-1);
        });

        this.$container.on('click', '[data-action="next-page"]', function() {
            self.navigatePage(1);
        });

        // Fullscreen toggle.
        this.$container.on('click', '[data-action="fullscreen"]', function() {
            self.toggleFullscreen();
        });
    };

    /**
     * Select a tool.
     *
     * @param {string} tool Tool name
     */
    GradingController.prototype.selectTool = function(tool) {
        this.currentTool = tool;

        // Update UI.
        this.$container.find('.tool-btn').removeClass('active');
        this.$container.find('.tool-btn[data-tool="' + tool + '"]').addClass('active');

        // Special handling for stamp tool.
        if (tool === 'stamp' && !this.currentStamp) {
            // Select first stamp if none selected.
            var firstStamp = this.$container.find('.stamp-item').first();
            if (firstStamp.length) {
                this.selectStamp(firstStamp.data('stamp-id'));
            }
        }
    };

    /**
     * Select a color.
     *
     * @param {string} color Hex color value
     */
    GradingController.prototype.selectColor = function(color) {
        this.currentColor = color;

        // Update UI.
        this.$container.find('.color-btn').removeClass('active');
        this.$container.find('.color-btn[data-color="' + color + '"]').addClass('active');
    };

    /**
     * Select a stamp.
     *
     * @param {string} stampId Stamp ID
     */
    GradingController.prototype.selectStamp = function(stampId) {
        this.currentStamp = stampId;
        this.selectTool('stamp');
    };

    /**
     * Navigate to a different page.
     *
     * @param {number} delta Page change (-1 for prev, +1 for next)
     */
    GradingController.prototype.navigatePage = function(delta) {
        var newPage = this.currentPage + delta;

        if (newPage < 1 || newPage > this.config.numPages) {
            return;
        }

        this.currentPage = newPage;
        this.renderPage();
    };

    /**
     * Render the current page.
     */
    GradingController.prototype.renderPage = function() {
        // Update page indicator.
        this.$container.find('[data-region="current-page"]').text(this.currentPage);

        // TODO: Integrate with local_pdfannotate viewer for actual PDF rendering.
        // This is a placeholder for the PDF.js integration.
    };

    /**
     * Load existing annotations from server.
     */
    GradingController.prototype.loadAnnotations = function() {
        var self = this;

        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_get_annotations',
            args: {
                feedbackid: this.config.feedbackId
            }
        }])[0].then(function(response) {
            self.annotations = JSON.parse(response.annotations);
            self.lastSavedState = JSON.stringify(self.annotations);
            self.renderAnnotations();
        }).catch(Notification.exception);
    };

    /**
     * Save annotations to server.
     *
     * @return {Promise}
     */
    GradingController.prototype.saveAnnotations = function() {
        var self = this;

        this.updateAutosaveStatus('saving');

        return Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_save_annotations',
            args: {
                feedbackid: this.config.feedbackId,
                annotations: JSON.stringify(this.annotations)
            }
        }])[0].then(function(response) {
            if (response.success) {
                self.lastSavedState = JSON.stringify(self.annotations);
                self.dirty = false;
                self.updateAutosaveStatus('saved');
            } else {
                self.updateAutosaveStatus('error');
            }
        }).catch(function(error) {
            self.updateAutosaveStatus('error');
            Notification.exception(error);
        });
    };

    /**
     * Render annotations on the canvas.
     */
    GradingController.prototype.renderAnnotations = function() {
        // TODO: Integrate with local_pdfannotate for actual rendering.
        // This is a placeholder for the annotation layer rendering.
    };

    /**
     * Set up autosave functionality.
     */
    GradingController.prototype.setupAutosave = function() {
        var self = this;
        var AUTOSAVE_DELAY = 3000; // 3 seconds.

        // Mark dirty on any annotation change.
        this.$container.on('annotation-changed', function() {
            self.dirty = true;
            self.updateAutosaveStatus('unsaved');

            // Clear existing timer.
            if (self.saveTimer) {
                clearTimeout(self.saveTimer);
            }

            // Set new timer.
            self.saveTimer = setTimeout(function() {
                if (self.dirty) {
                    self.saveAnnotations();
                }
            }, AUTOSAVE_DELAY);
        });

        // Save on page unload.
        $(window).on('beforeunload', function() {
            if (self.dirty) {
                self.saveAnnotations();
                return Str.get_string('unsavedchanges', 'assignfeedback_annotatepdf');
            }
        });
    };

    /**
     * Update autosave status indicator.
     *
     * @param {string} status Status: 'saved', 'saving', 'unsaved', 'error'
     */
    GradingController.prototype.updateAutosaveStatus = function(status) {
        var $indicator = this.$container.find('.autosave-status');
        $indicator.attr('data-status', status);

        Str.get_string(status, 'core').then(function(str) {
            $indicator.find('.status-text').text(str);
        }).catch(function() {
            $indicator.find('.status-text').text(status);
        });
    };

    /**
     * Set up keyboard shortcuts.
     */
    GradingController.prototype.setupKeyboardShortcuts = function() {
        var self = this;

        $(document).on('keydown', function(e) {
            // Only handle when container is visible.
            if (!self.$container.is(':visible')) {
                return;
            }

            // Ctrl+S: Save.
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                self.saveAnnotations();
                return;
            }

            // Ctrl+Z: Undo (placeholder).
            if (e.ctrlKey && e.key === 'z') {
                e.preventDefault();
                // TODO: Implement undo.
                return;
            }

            // Tool shortcuts (when no modifier).
            if (!e.ctrlKey && !e.altKey && !e.metaKey) {
                switch (e.key.toLowerCase()) {
                    case 'p':
                        self.selectTool('pen');
                        break;
                    case 'h':
                        self.selectTool('highlighter');
                        break;
                    case 'e':
                        self.selectTool('eraser');
                        break;
                    case 't':
                        self.selectTool('text');
                        break;
                    case 's':
                        self.selectTool('stamp');
                        break;
                    case 'a':
                        self.selectTool('arrow');
                        break;
                }
            }

            // Page navigation with arrow keys.
            if (e.key === 'ArrowLeft') {
                self.navigatePage(-1);
            } else if (e.key === 'ArrowRight') {
                self.navigatePage(1);
            }
        });
    };

    /**
     * Toggle fullscreen mode.
     */
    GradingController.prototype.toggleFullscreen = function() {
        var container = this.$container[0];

        if (!document.fullscreenElement) {
            if (container.requestFullscreen) {
                container.requestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        }
    };

    /**
     * Insert a quick comment at the current position.
     *
     * @param {string} text Comment text
     * @param {string} color Comment color
     */
    GradingController.prototype.insertQuickComment = function(text, color) {
        // TODO: Implement insertion at cursor position.
        // For now, just trigger the annotation change event with the text and color.
        this.$container.trigger('annotation-changed', {text: text, color: color});
    };

    /**
     * Initialize grading module.
     *
     * @param {Object} config Configuration object
     */
    function init(config) {
        return new GradingController(config);
    }

    return {
        init: init
    };
});
