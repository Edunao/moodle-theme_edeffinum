// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * JS logic for course drawer modal.
 *
 * @package     theme_edeffinum
 * @copyright   2025 Edunao SAS (contact@edunao.com)
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([
    'jquery',
    'core/ajax',
    'core/modal_factory',
    'core/modal_events'
], function($, ajax, ModalFactory, ModalEvents) {

    let currentModal = null;

    function showDrawer(courseid) {
        if (currentModal) {
            currentModal.destroy();
            currentModal = null;
        }

        ajax.call([{
            methodname: 'theme_edeffinum_get_course_details',
            args: { id: courseid }
        }])[0].done(function(response) {

            const modalParams = {
                title: '',
                type: ModalFactory.types.DEFAULT,
                body: response.html_content
            };

            ModalFactory.create(modalParams).done(function(modal) {
                const modalRoot = modal.getRoot();

                // Apply correct modal class (drawer style on the left)
                modalRoot.addClass('drawer-course-modal drawer-left');

                // Inject domain & techno in modal header (real one)
                const tagContainer = $('<div class="tag-container"></div>');
                if (response.domain) tagContainer.append(`<span class="detail-tag">${response.domain}</span>`);
                if (response.techno) tagContainer.append(`<span class="detail-tag">${response.techno}</span>`);
                if (response.thematic) tagContainer.append(`<span class="detail-tag">${response.thematic}</span>`);
                modalRoot.find('.modal-header[data-region="header"]').prepend(tagContainer);

                // Inject access button in real modal footer
                const accessButton = $(`
                <a class="btn btn-primary" href="${response.courseurl}">
                    Accès
                </a>
            `);
                modalRoot.find('.modal-footer[data-region="footer"]').removeClass('hidden').append(accessButton);

                // Modal lifecycle
                modalRoot.on(ModalEvents.hidden, function() {
                    modal.destroy();
                    currentModal = null;
                    window.location.hash = null;
                });

                currentModal = modal;
                modal.show();
            }).fail(console.error);

        }).fail(console.error);
    }

    return {
        init: function() {
            $(document).on('click', '.course-tile', function(e) {
                e.preventDefault();
                const courseid = $(this).data('courseid');
                if (courseid) {
                    showDrawer(courseid);
                }
            });

            $(document).on('click', '.close-drawer', function(e) {
                e.preventDefault();
                if (currentModal) {
                    currentModal.hide();
                }
            });
        }
    };
});
