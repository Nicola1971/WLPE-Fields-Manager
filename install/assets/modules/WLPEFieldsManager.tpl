/**
 * WLPE Fields Manager
 *
 * Shows, adds, renames and deletes the custom fields of WebLoginPE, with a backup before every deletion
 *
 * @category    module
 * @version     1.0.0
 * @author      Nicola Lambathakis
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @icon        fa fa-id-card-o
 * @internal    @shareparams 0
 * @internal    @installset base
 * @internal    @modx_category Admin
 * @internal    @properties &custom_table=WebLoginPE custom table (empty uses the one of the WebLoginPEFields plugin, or the default one);string; &backup_dir=Backup folder (relative to site root or absolute path);string;assets/backup/wlpefieldsmanager/
 * @documentation Requirements: Evolution CMS 1.4.x, WebLoginPE. https://www.tattoocms.it/extras/modules/wlpefieldsmanager.html
 * @reportissues https://github.com/Nicola1971/WLPE-Fields-Manager/issues
 * @lastupdate  29/12/2026
 */
return require MODX_BASE_PATH . 'assets/modules/wlpefieldsmanager/wlpefieldsmanager.module.php';
