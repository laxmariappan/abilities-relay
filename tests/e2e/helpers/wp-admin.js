/**
 * Shared helpers for wp-admin e2e tests.
 */

const WP_ADMIN_USER = process.env.WP_USERNAME || 'admin';
const WP_ADMIN_PASS = process.env.WP_PASSWORD || 'password';

/**
 * Log in to wp-admin and navigate to a path.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} path  Relative path under /wp-admin/, e.g. '/' or 'options-general.php?page=abilities-relay-settings'
 */
async function loginAndGo( page, path = '/' ) {
	await page.goto( `/wp-login.php` );
	await page.fill( '#user_login', WP_ADMIN_USER );
	await page.fill( '#user_pass', WP_ADMIN_PASS );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
	await page.goto( `/wp-admin/${ path }` );
}

module.exports = { loginAndGo };
