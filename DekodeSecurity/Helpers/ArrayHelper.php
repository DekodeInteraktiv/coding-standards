<?php
/**
 * Helper: array literals
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Helpers;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Arrays;
use PHPCSUtils\Utils\GetTokensAsString;
use PHPCSUtils\Utils\PassedParameters;
use PHPCSUtils\Utils\TextStrings;

/**
 * Class ArrayHelper
 */
final class ArrayHelper {

	/**
	 * Get the items of an array literal.
	 *
	 * @param File $phpcs_file The file being scanned.
	 * @param int  $start      The first token of the expression.
	 * @param int  $end        The last token of the expression.
	 *
	 * @return array<int, array{key: string|false|null, ptr: int, start: int, end: int}>|false The items, where key is null
	 *                                                                                         without a key and false when
	 *                                                                                         it can not be determined.
	 *                                                                                         False when the expression is
	 *                                                                                         not an array literal.
	 */
	public static function get_items( File $phpcs_file, int $start, int $end ): array|false {
		$tokens = $phpcs_file->getTokens();
		$first  = $phpcs_file->findNext( Tokens::$emptyTokens, $start, $end + 1, true );
		$last   = $phpcs_file->findPrevious( Tokens::$emptyTokens, $end, $start - 1, true );
		$array  = false === $first ? false : Arrays::getOpenClose( $phpcs_file, $first );

		if ( false === $array || $array['closer'] !== $last ) {
			return false;
		}

		$items = [];
		foreach ( PassedParameters::getParameters( $phpcs_file, $first ) as $item ) {
			$arrow       = Arrays::getDoubleArrowPtr( $phpcs_file, $item['start'], $item['end'] );
			$value_start = false === $arrow ? $item['start'] : $arrow + 1;
			$value_first = $phpcs_file->findNext( Tokens::$emptyTokens, $value_start, $item['end'] + 1, true );
			$item_first  = $phpcs_file->findNext( Tokens::$emptyTokens, $item['start'], $item['end'] + 1, true );
			$key         = null;

			if ( false !== $arrow ) {
				$key = \trim( GetTokensAsString::compact( $phpcs_file, $item['start'], $arrow - 1, true ) );
				$key = \preg_match( '/^(?:\d+|\'[^\'$]*\'|"[^"$]*")$/', $key ) ? TextStrings::stripQuotes( $key ) : false;
			} elseif ( false !== $value_first && T_ELLIPSIS === $tokens[ $value_first ]['code'] ) {
				$key = false;
			}

			$items[] = [
				'key'   => $key,
				'ptr'   => false === $item_first ? $item['start'] : $item_first,
				'start' => $value_start,
				'end'   => $item['end'],
			];
		}

		return $items;
	}

	/**
	 * Find the item that sets a key, the way PHP builds the array: a later item replaces an earlier one.
	 *
	 * @param array<int, array{key: string|false|null, ptr: int, start: int, end: int}> $items The items, as get_items() gives them.
	 * @param string                                                                    $key   The key.
	 *
	 * @return int|false|null The index of the item that sets the key. False when no item sets it, and null when a
	 *                        spread or a computed key after the last item with the key could set it.
	 */
	public static function find_key( array $items, string $key ): int|false|null {
		$found = false;
		foreach ( $items as $index => $item ) {
			if ( $key === $item['key'] ) {
				$found = $index;
			} elseif ( false === $item['key'] ) {
				$found = null;
			}
		}

		return $found;
	}
}
