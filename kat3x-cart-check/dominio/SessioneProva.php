<?php
declare(strict_types=1);
namespace Kat3x\CartCheck;
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * A WooCommerce session that lives only in memory, for the duration of WooCommerce's own calculation of the test cart.
 * It has no cookie, no database row and no save: what the calculation stores in it disappears with the object.
 * Loaded only when WooCommerce is loaded (Carrello::conto), because it extends a WooCommerce class.
 */
final class SessioneProva extends \WC_Session
{
    public function __construct()
    {
        $this->_customer_id = '0';
        $this->_data = [];
        $this->_dirty = false;
    }

    public function save_data(): void {}

    public function destroy_session(): void { $this->_data = []; }

    public function has_session(): bool { return false; }

    public function set_customer_session_cookie($set): void {}
}
