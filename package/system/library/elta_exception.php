<?php
namespace Fcommerce\System\Library\Extension\EltaCourier;
/**
 * Class EltaException
 *
 * $uncertain is true when no clear answer came back from ELTA: the request may still have been carried out there.
 *
 * @package Fcommerce\System\Library\Extension\EltaCourier
 */
class EltaException extends \RuntimeException {
	/**
	 * Constructor
	 *
	 * @param string $message
	 * @param bool   $uncertain
	 */
	public function __construct(string $message, public readonly bool $uncertain = false) {
		parent::__construct($message);
	}
}
