/**
 *
 * This file is part of the "Task management" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 */

/**
 * Task board: confirmation before completing/removing a task and switching the repetition fields on and off.
 * The texts come from data-* attributes (no inline script, works with a Content Security Policy).
 */
(function () {
	'use strict';

	function init() {
		document.querySelectorAll('[data-confirm]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				if (!window.confirm(button.dataset.confirm)) {
					event.preventDefault();
				}
			});
		});

		document.querySelectorAll('[data-repetition="toggle"]').forEach(function (checkbox) {
			var form = checkbox.closest('form');
			var sync = function () {
				form.querySelectorAll('.repetition').forEach(function (field) {
					field.disabled = !checkbox.checked;
				});
			};
			checkbox.addEventListener('change', sync);
			sync();
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
