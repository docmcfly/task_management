# Typo3 Extension :: Task management

A simple task management: create, delete and complete tasks, display open and closed tasks, repeat tasks automatically.

## Change log

Not every version listed here has been released. Especially during larger restructurings, intermediate steps are listed as versions of their own, so that it stays clear how the finally released state was reached.

* 5.3.4 :: FIX: The mail template paths use numeric keys. With text keys, mails created by the TemplatedEmailFactory failed (TypeError) on sites with own e-mail paths, which includes sites using the set `typo3/email`.
* 5.3.3 :: MTN: Uniform license header in all PHP, JavaScript and TypoScript files of the extension.
* 5.3.2 :: FIX: Translations: the missing English texts of the task board (repetition and its units), the message "You are not logged in." of the settings plugin, the labels of the task record fields and the greeting of the info mail (now on its own lines below a note why the mail was sent) were added. Clearer and corrected texts in English and German (German labels in gender-neutral form, frontend texts address the user with "du"); the scheduler task is called "Informer service". MTN: all language files in XLIFF 1.2 with a uniform header; unused entries and the unused file `locallang_csh_tx_todomanagement_domain_model_todo.xlf` were removed.
* 5.3.1 :: MTN: All metadata is in `composer.json` (title and description, keywords, version, dependencies); `ext_emconf.php` was removed (allowed since TYPO3 14.2 in classic mode as well).
* 5.3.0 :: UPD: **Breaking change:** The static TypoScript template "TaskManagement" was replaced by the site set "Task management" (`cylancer/cy-task-management`). Remove the static template from your TypoScript record and add the site set to your site (see "Installation"). The paths of own templates, partials and layouts are site settings now. The old TypoScript had no effect (wrong key `plugin.tx_taskmanagement`, undefined constants), so nothing changes in the output.
* 5.2.0 :: UPD: jQuery is no longer needed: the task board uses a small own script (`taskboard.js`); the texts of the confirmation dialogs come from `data-*` attributes instead of an inline script. Visitors who are not logged in see the task lists, but no form and no buttons. Unique ids and labels for the form fields, no `multipart/form-data` forms any more. FIX: an undefined variable with HTML output was removed from the settings template. Templates without XHTML doctype.
* 5.1.2 :: CLN: **Breaking change:** The upgrade wizard for the update from version 3.x (copy of `tx_taskmanagement_domain_model_task` into `tx_cytaskmanagement_domain_model_task`) was removed. If you still run version 3.x, update to version 4.x first and run its upgrade wizard, then update to this version. The old scheduler field provider class was removed as well.
* 5.1.1 :: FIX: Done tasks are grouped by year and month (before, e.g. November of two years were shown under one heading); the heading shows the year. Info mail: the parent groups of all selected frontend user groups are included (before only those of the last group). The due date of repeated tasks is compared with a four-digit year. Creating, completing, duplicating and deleting tasks requires a logged in frontend user. A failing info mail no longer stops the other mails; errors and an invalid task configuration are written to the TYPO3 log. MTN: mails are created with the `TemplatedEmailFactory`, code cleanup (unused properties and methods, types).
* 5.1.0 :: UPD: The scheduler task "Informer service" is a native TYPO3 14 task type: storage page and target page are chosen in the page tree, the frontend user groups in a selection list, all values are checked when the task is saved. The site of the link in the info mail is taken from the target page (the field "Site identifier" was removed). Existing tasks are migrated automatically; **check the frontend user groups of existing tasks after the update** (see "Configuration"). The setting "Info mail when a repeated task is added" can be changed in the backend (frontend users). Cleanup of the task table TCA (no workspaces and translations; the columns stay in the database until you remove them in the database analysis) and of the FlexForm.
* 5.0.1 :: FIX: Plugin registration for TYPO3 14.3 (`addPlugin()` without the old `CType` argument, FlexForm via `columnsOverrides` instead of the deprecated `addPiFlexFormValue()`). The task board plugin shows its settings and the record storage page in the tab "Common settings".
* 5.0.0 :: UPD: **Breaking change:** TYPO3 14.3 only (TYPO3 13.4 is no longer supported). Fixed the extension key in `composer.json` (`cy_task_management`) and the package name (`cylancer/cy_task_management`). Removed the empty `ext_tables.php`.
<details>
<summary>Versions before 5.0</summary>

* 4.1.0 :: UPD: Release the bootstrap version 16
* 4.0.2 :: CLN: Cleaning the fe users integration
* 4.0.1 :: UPD: Update TCA configuration
* 4.0.0 :: UPD: Update to TYPO3 13.4 and bootstrap 15.0
* 3.0.1 :: FIX: Fix the page validation in the task management task.
* 3.0.0 :: UPD: Update to TYPO3 12.4 and bootstrap 13.0
* 2.2.4 :: FIX: Fix the sql query in the task management task.
* 2.2.3 :: FIX: Fix deletion of tasks.
* 2.2.2 :: FIX: Fix the missing jquery and a translation
* 2.2.1 :: FIX: Fix the plugin registration/configuration.
* 2.2.0 :: UPD: Release the bootstrap version 15
* 2.0.x :: UPD: Full migration to TYPO3 11.5
* 1.3.0 :: UPD: Update: make this plugin TYPO3 11.5 LTS ready
* 1.2.0 :: UPD: Update: a user group is informed if a repeated task is added to the open tasks.
* 1.1.0 :: UPD: Update: you can repeat task define and an background batch job repeats the task.
* 1.0.1 :: INI: First productive version

</details>

## Requirements

* TYPO3 14.3
* PHP 8.2 or newer
* Bootstrap Package 16
* Update from version 3.x: update to version 4.x first (see "Migration from version 3.x")

## Limitations

* Only logged in frontend users can create, complete, duplicate and delete tasks. Other visitors only see the lists (protect the page if the tasks are internal).
* Use the task board plugin only once per page (the form fields have fixed ids).

## Installation

1. Install the extension (Extension Manager or Composer) and activate it.
2. Update the database (Admin Tools > Maintenance > Analyze Database Structure) and flush the caches.

### Activate the site set

Add the site set "Task management" to your site: Site Management > Sites > edit your site > "Sets" > add "Task management" > save.

If you update from version 4.x: remove the static template "TaskManagement" from your TypoScript record (Site Management > TypoScript > Edit TypoScript record > "Advanced Options" > "Include TypoScript sets"). Do not use both.

## Configuration

### Scheduler task "Informer service"

Repeated tasks are put on the task board again by a scheduler task. It also sends an info mail to the members of the selected frontend user groups (only to persons who switched on the info mail in the plugin "Task management: personal settings" or in their frontend user record).

Add the task in the backend module "Scheduler" (group "Task management", task "Informer service") and run it e.g. once a day.

| Field | Meaning |
| --- | --- |
| Task storage page | The folder with the tasks (the record storage page of the task board plugin). |
| Frontend user groups to be informed | Members of these groups get the info mail. Members of parent groups are included. |
| Target page | The page with the task board plugin. The info mail links to this page; the site (domain) of the link is the site of this page. |
| Sender name | Name of the sender of the info mail. Empty: "Informer service". The sender address is the system mail address of TYPO3. |
| Subject of the info mail | Required. |

After the update from version 4 the existing task is migrated automatically. If the extension was not active while TYPO3 migrated the scheduler tasks, the frontend user groups are empty: select them again and save the task.

## Add the plugin to your website

| Plugin | Purpose |
| --- | --- |
| Task management board | Lists open and done tasks (done tasks of the last 14 months). Logged in frontend users create, complete, duplicate and delete tasks. |
| Task management: personal settings | Logged in frontend users switch the info mail for repeated tasks on or off. |

### Plugin settings (task management board)

The tab "Common settings" of the plugin contains:

| Setting | Meaning |
| --- | --- |
| Representation form | "Simple": only a title for new tasks. "All options": also a repetition (every n days, weeks, months or years). |
| Record storage page | The folder in which the tasks are stored. Use the same folder in the scheduler task. |

### Own templates

The paths are site settings (Site Management > Settings > category "Task management"):

| Setting | Default |
| --- | --- |
| Path to the templates | `EXT:cy_task_management/Resources/Private/Templates/` |
| Path to the partials | `EXT:cy_task_management/Resources/Private/Partials/` |
| Path to the layouts | `EXT:cy_task_management/Resources/Private/Layouts/` |

Set a path to a folder of your site package, e.g. `EXT:my_sitepackage/Resources/Private/Extensions/CyTaskManagement/Templates/`, and copy only the templates you want to change (same sub folder and file name, e.g. `Taskboard/Show.html`). Missing files are taken from the extension.

## Migration from version 3.x

Version 3.x stored the tasks in the table `tx_taskmanagement_domain_model_task`. Version 4.x contains an upgrade wizard that copies them into `tx_cytaskmanagement_domain_model_task`. This wizard is no longer part of version 5:

1. Update to the latest version 4.x (TYPO3 13.4) and run the upgrade wizard "Migration of the task management entries to the new database table".
2. Then update TYPO3 and this extension to version 5.

The old table `tx_taskmanagement_domain_model_task` is not used any more. You can remove it in the database analysis (back up the database first).
