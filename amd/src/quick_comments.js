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
 * Quick comments UI controller.
 *
 * MBS-7291: Manages quick comments sidebar for PDF annotation.
 *
 * @module     assignfeedback_annotatepdf/quick_comments
 * @copyright  2026 ISB Bayern
 * @author     Dr. Peter Mayer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define([
    'jquery',
    'core/ajax',
    'core/notification',
    'core/str',
    'core/templates',
    'core/modal_factory',
    'core/modal_events'
], function($, Ajax, Notification, Str, Templates, ModalFactory, ModalEvents) {

    /**
     * Quick Comments controller constructor.
     *
     * @class
     * @param {number} contextId Context ID
     * @param {jQuery} $container Container element
     * @param {Object} gradingController Parent grading controller
     */
    function QuickComments(contextId, $container, gradingController) {
        this.contextId = contextId;
        this.$container = $container;
        this.gradingController = gradingController;
        this.comments = [];

        this.init();
    }

    /**
     * Initialize quick comments.
     */
    QuickComments.prototype.init = function() {
        this.bindEvents();
    };

    /**
     * Bind event handlers.
     */
    QuickComments.prototype.bindEvents = function() {
        var self = this;

        // Insert quick comment on click.
        this.$container.on('click', '.quickcomment-insert', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $item = $(this).closest('.quickcomment-item');
            var text = $item.data('text');
            var color = $item.data('color');
            var id = $item.data('id');

            self.gradingController.insertQuickComment(text, color);
            self.incrementUsage(id);
        });

        // Add new quick comment.
        this.$container.on('click', '[data-action="add-quickcomment"]', function(e) {
            e.preventDefault();
            self.showAddModal();
        });

        // Edit quick comment on double-click.
        this.$container.on('dblclick', '.quickcomment-item', function(e) {
            e.preventDefault();
            var $item = $(this);
            self.showEditModal($item.data('id'), $item.data('text'), $item.data('color'));
        });

        // Context menu for delete.
        this.$container.on('contextmenu', '.quickcomment-item', function(e) {
            e.preventDefault();
            var id = $(this).data('id');
            self.confirmDelete(id);
        });
    };

    /**
     * Show modal for adding a new quick comment.
     */
    QuickComments.prototype.showAddModal = function() {
        var self = this;

        Promise.all([
            Str.get_strings([
                {key: 'addquickcomment', component: 'assignfeedback_annotatepdf'},
                {key: 'save', component: 'core'},
                {key: 'cancel', component: 'core'}
            ]),
            self.getFormHtml('', '#000000')
        ]).then(function(results) {
            var strings = results[0];
            var formHtml = results[1];

            return ModalFactory.create({
                type: ModalFactory.types.SAVE_CANCEL,
                title: strings[0],
                body: formHtml
            });
        }).then(function(modal) {
            modal.getRoot().on(ModalEvents.save, function() {
                var text = modal.getRoot().find('[name="quickcomment_text"]').val();
                var color = modal.getRoot().find('[name="quickcomment_color"]').val();

                if (text.trim()) {
                    self.addComment(text.trim(), color);
                }
            });

            modal.show();
        }).catch(Notification.exception);
    };

    /**
     * Show modal for editing an existing quick comment.
     *
     * @param {number} id Comment ID
     * @param {string} text Current text
     * @param {string} color Current color
     */
    QuickComments.prototype.showEditModal = function(id, text, color) {
        var self = this;

        Promise.all([
            Str.get_strings([
                {key: 'editquickcomment', component: 'assignfeedback_annotatepdf'},
                {key: 'save', component: 'core'}
            ]),
            self.getFormHtml(text, color)
        ]).then(function(results) {
            var strings = results[0];
            var formHtml = results[1];

            return ModalFactory.create({
                type: ModalFactory.types.SAVE_CANCEL,
                title: strings[0],
                body: formHtml
            });
        }).then(function(modal) {
            modal.getRoot().on(ModalEvents.save, function() {
                var newText = modal.getRoot().find('[name="quickcomment_text"]').val();
                var newColor = modal.getRoot().find('[name="quickcomment_color"]').val();

                if (newText.trim()) {
                    self.updateComment(id, newText.trim(), newColor);
                }
            });

            modal.show();
        }).catch(Notification.exception);
    };

    /**
     * Get form HTML via Mustache template.
     *
     * @param {string} text Current text
     * @param {string} color Current color
     * @return {Promise<string>} Promise resolving to HTML string
     */
    QuickComments.prototype.getFormHtml = function(text, color) {
        return Templates.renderForPromise('assignfeedback_annotatepdf/quickcomment_form', {
            text: text,
            color: color || '#000000'
        }).then(function(result) {
            return result.html;
        });
    };

    /**
     * Add a new quick comment.
     *
     * @param {string} text Comment text
     * @param {string} color Comment color
     */
    QuickComments.prototype.addComment = function(text, color) {
        var self = this;

        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_save_quick_comment',
            args: {
                contextid: this.contextId,
                text: text,
                color: color
            }
        }])[0].then(function() {
            self.refreshList();
        }).catch(Notification.exception);
    };

    /**
     * Update an existing quick comment.
     *
     * @param {number} id Comment ID
     * @param {string} text New text
     * @param {string} color New color
     */
    QuickComments.prototype.updateComment = function(id, text, color) {
        var self = this;

        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_update_quick_comment',
            args: {
                id: id,
                text: text,
                color: color
            }
        }])[0].then(function() {
            self.refreshList();
        }).catch(Notification.exception);
    };

    /**
     * Show delete confirmation.
     *
     * @param {number} id Comment ID
     */
    QuickComments.prototype.confirmDelete = function(id) {
        var self = this;

        Str.get_string('deletequickcomment', 'assignfeedback_annotatepdf').then(function(title) {
            return Notification.confirm(
                title,
                '',
                Str.get_string('delete', 'core'),
                Str.get_string('cancel', 'core'),
                function() {
                    self.deleteComment(id);
                }
            );
        }).catch(Notification.exception);
    };

    /**
     * Delete a quick comment.
     *
     * @param {number} id Comment ID
     */
    QuickComments.prototype.deleteComment = function(id) {
        var self = this;

        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_delete_quick_comment',
            args: {id: id}
        }])[0].then(function() {
            self.refreshList();
        }).catch(Notification.exception);
    };

    /**
     * Increment usage count for a quick comment.
     *
     * @param {number} id Comment ID
     */
    QuickComments.prototype.incrementUsage = function(id) {
        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_increment_quick_comment_usage',
            args: {id: id}
        }])[0].catch(function() {
            // Silently ignore errors for usage tracking.
        });
    };

    /**
     * Refresh the quick comments list.
     */
    QuickComments.prototype.refreshList = function() {
        var self = this;

        Ajax.call([{
            methodname: 'assignfeedback_annotatepdf_get_quick_comments',
            args: {contextid: this.contextId}
        }])[0].then(function(response) {
            return self.renderList(response.comments);
        }).catch(Notification.exception);
    };

    /**
     * Render the list of quick comments via Mustache template.
     *
     * @param {Array} comments Array of comment objects
     */
    QuickComments.prototype.renderList = function(comments) {
        var $list = this.$container.find('.quickcomments-list');

        return Templates.renderForPromise('assignfeedback_annotatepdf/quickcomment_list', {
            hascomments: comments.length > 0,
            comments: comments.map(function(comment) {
                return {
                    id: comment.id,
                    text: comment.text,
                    color: comment.color
                };
            }),
            emptymessage: M.util.get_string('nocomments', 'assignfeedback_annotatepdf')
        }).then(function(result) {
            $list.html(result.html);
            Templates.runTemplateJS(result.js);
        });
    };

    return QuickComments;
});
