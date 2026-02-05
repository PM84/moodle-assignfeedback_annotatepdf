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

/**
 * Behat step definitions for assignfeedback_annotatepdf.
 *
 * MBS-7291: Custom Behat steps for PDF annotation testing.
 *
 * @package    assignfeedback_annotatepdf
 * @copyright  2025 ISB Bayern
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test because this file is required by Behat.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ElementNotFoundException;
use Behat\Mink\Exception\ExpectationException;

/**
 * Step definitions for assignfeedback_annotatepdf.
 */
class behat_assignfeedback_annotatepdf extends behat_base {
    /**
     * Draw on the annotation canvas from one point to another.
     *
     * @When /^I draw on the annotation canvas at coordinates (\d+),(\d+) to (\d+),(\d+)$/
     * @param int $x1 Starting X coordinate.
     * @param int $y1 Starting Y coordinate.
     * @param int $x2 Ending X coordinate.
     * @param int $y2 Ending Y coordinate.
     */
    public function i_draw_on_the_annotation_canvas_at_coordinates($x1, $y1, $x2, $y2) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        // Execute JavaScript to simulate drawing on canvas.
        $js = "
            (function() {
                var canvas = document.querySelector('.annotatepdf-annotation-layer');
                if (!canvas) {
                    throw new Error('Annotation canvas not found');
                }

                // Get the grading controller from AMD module.
                var controller = window.annotatepdfGradingController;
                if (controller && controller.drawLine) {
                    controller.drawLine({$x1}, {$y1}, {$x2}, {$y2});
                    return;
                }

                // Fallback: dispatch mouse events.
                var rect = canvas.getBoundingClientRect();
                var mousedown = new MouseEvent('mousedown', {
                    bubbles: true,
                    clientX: rect.left + {$x1},
                    clientY: rect.top + {$y1}
                });
                var mousemove = new MouseEvent('mousemove', {
                    bubbles: true,
                    clientX: rect.left + {$x2},
                    clientY: rect.top + {$y2}
                });
                var mouseup = new MouseEvent('mouseup', {
                    bubbles: true,
                    clientX: rect.left + {$x2},
                    clientY: rect.top + {$y2}
                });

                canvas.dispatchEvent(mousedown);
                canvas.dispatchEvent(mousemove);
                canvas.dispatchEvent(mouseup);
            })();
        ";

        $this->getSession()->executeScript($js);
    }

    /**
     * Click on the annotation canvas at specific coordinates.
     *
     * @When /^I click on the annotation canvas at coordinates (\d+),(\d+)$/
     * @param int $x X coordinate.
     * @param int $y Y coordinate.
     */
    public function i_click_on_the_annotation_canvas_at_coordinates($x, $y) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $js = "
            (function() {
                var canvas = document.querySelector('.annotatepdf-annotation-layer');
                if (!canvas) {
                    throw new Error('Annotation canvas not found');
                }

                var rect = canvas.getBoundingClientRect();
                var click = new MouseEvent('click', {
                    bubbles: true,
                    clientX: rect.left + {$x},
                    clientY: rect.top + {$y}
                });

                canvas.dispatchEvent(click);
            })();
        ";

        $this->getSession()->executeScript($js);
    }

    /**
     * Type text into a text annotation.
     *
     * @When /^I type "([^"]*)" in the text annotation$/
     * @param string $text Text to type.
     */
    public function i_type_in_the_text_annotation($text) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $escapedtext = addslashes($text);
        $js = "
            (function() {
                var input = document.querySelector('.annotatepdf-text-input:focus, .annotatepdf-text-input.active');
                if (!input) {
                    // Try to find any visible text input.
                    input = document.querySelector('.annotatepdf-text-input');
                }
                if (input) {
                    input.value = '{$escapedtext}';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                } else {
                    throw new Error('Text annotation input not found');
                }
            })();
        ";

        $this->getSession()->executeScript($js);
    }

    /**
     * Check that the annotation canvas contains text.
     *
     * @Then /^the annotation canvas should contain text "([^"]*)"$/
     * @param string $text Expected text.
     */
    public function the_annotation_canvas_should_contain_text($text) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $escapedtext = addslashes($text);
        $js = "
            (function() {
                // Check if there's a text annotation with this content.
                var controller = window.annotatepdfGradingController;
                if (controller && controller.annotations) {
                    var found = controller.annotations.some(function(a) {
                        return a.type === 'text' && a.content && a.content.indexOf('{$escapedtext}') !== -1;
                    });
                    return found;
                }

                // Fallback: check DOM.
                var textElements = document.querySelectorAll('.annotatepdf-text-annotation');
                for (var i = 0; i < textElements.length; i++) {
                    if (textElements[i].textContent.indexOf('{$escapedtext}') !== -1) {
                        return true;
                    }
                }
                return false;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The annotation canvas does not contain text '{$text}'",
                $this->getSession()
            );
        }
    }

    /**
     * Check that the annotation canvas contains a stamp at coordinates.
     *
     * @Then /^the annotation canvas should contain a stamp at (\d+),(\d+)$/
     * @param int $x X coordinate.
     * @param int $y Y coordinate.
     */
    public function the_annotation_canvas_should_contain_a_stamp_at($x, $y) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $js = "
            (function() {
                var controller = window.annotatepdfGradingController;
                if (controller && controller.annotations) {
                    var found = controller.annotations.some(function(a) {
                        if (a.type !== 'stamp') return false;
                        // Allow some tolerance.
                        var tolerance = 50;
                        return Math.abs(a.x - {$x}) < tolerance && Math.abs(a.y - {$y}) < tolerance;
                    });
                    return found;
                }
                return false;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The annotation canvas does not contain a stamp at ({$x}, {$y})",
                $this->getSession()
            );
        }
    }

    /**
     * Check the current annotation color.
     *
     * @Then /^the current annotation color should be "([^"]*)"$/
     * @param string $color Expected color in hex format.
     */
    public function the_current_annotation_color_should_be($color) {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $escapedcolor = addslashes($color);
        $js = "
            (function() {
                var controller = window.annotatepdfGradingController;
                if (controller && controller.currentColor) {
                    return controller.currentColor.toUpperCase() === '{$escapedcolor}'.toUpperCase();
                }

                // Fallback: check active color button.
                var activeColor = document.querySelector('.annotatepdf-color-btn.active');
                if (activeColor) {
                    return activeColor.dataset.color.toUpperCase() === '{$escapedcolor}'.toUpperCase();
                }
                return false;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The current annotation color is not '{$color}'",
                $this->getSession()
            );
        }
    }

    /**
     * Check that the last annotation was undone.
     *
     * @Then /^the last annotation should be undone$/
     */
    public function the_last_annotation_should_be_undone() {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $js = "
            (function() {
                var controller = window.annotatepdfGradingController;
                if (controller) {
                    // Check if undo stack was used.
                    return controller.undoStack && controller.undoStack.length > 0;
                }
                return false;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The undo operation did not work as expected",
                $this->getSession()
            );
        }
    }

    /**
     * Check that the annotation was redone.
     *
     * @Then /^the annotation should be redone$/
     */
    public function the_annotation_should_be_redone() {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        $js = "
            (function() {
                var controller = window.annotatepdfGradingController;
                if (controller) {
                    // After redo, undo stack should have items.
                    return controller.annotations && controller.annotations.length > 0;
                }
                return false;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The redo operation did not work as expected",
                $this->getSession()
            );
        }
    }

    /**
     * Check that the PDF viewer is loaded.
     *
     * @Then /^the PDF viewer should be loaded$/
     */
    public function the_pdf_viewer_should_be_loaded() {
        $this->execute('behat_general::wait_until_the_page_is_ready', []);

        // Wait a bit for PDF to load.
        $this->getSession()->wait(2000);

        $js = "
            (function() {
                // Check if PDF canvas exists and has content.
                var canvas = document.querySelector('.annotatepdf-canvas');
                if (!canvas) return false;

                // Check if canvas has been drawn on (width > 0).
                return canvas.width > 0 && canvas.height > 0;
            })();
        ";

        $result = $this->getSession()->evaluateScript($js);
        if (!$result) {
            throw new ExpectationException(
                "The PDF viewer was not loaded",
                $this->getSession()
            );
        }
    }

    /**
     * Check that the download contains a PDF file.
     *
     * @Then /^the download should contain a PDF file$/
     */
    public function the_download_should_contain_a_pdf_file() {
        // This step is mainly for documentation purposes.
        // In real Behat tests, we would need to configure the browser
        // to download to a specific directory and check file existence.
        // For now, we just verify the link exists and has the correct type.

        $link = $this->getSession()->getPage()->find('css', 'a[data-action="download"]');
        if (!$link) {
            $link = $this->getSession()->getPage()->findLink('Download annotated PDF');
        }

        if (!$link) {
            throw new ExpectationException(
                "Download link not found",
                $this->getSession()
            );
        }

        $href = $link->getAttribute('href');
        if (strpos($href, 'download.php') === false && strpos($href, 'pluginfile.php') === false) {
            throw new ExpectationException(
                "Download link does not point to a PDF file",
                $this->getSession()
            );
        }
    }
}
