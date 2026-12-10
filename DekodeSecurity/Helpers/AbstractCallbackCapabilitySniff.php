<?php
/**
 * Abstract sniff: callback capability
 *
 * Finds the function a callback refers to and tells whether it checks a
 * capability, for sniffs that inspect a callback passed to a function call.
 *
 * @package DekodeSecurity
 */

declare( strict_types = 1 );

namespace DekodeSecurity\Helpers;

use PHP_CodeSniffer\Util\Tokens;
use PHPCSUtils\Utils\Conditions;
use PHPCSUtils\Utils\GetTokensAsString;
use PHPCSUtils\Utils\Namespaces;
use PHPCSUtils\Utils\UseStatements;
use WordPressCS\WordPress\AbstractFunctionParameterSniff;

/**
 * Class AbstractCallbackCapabilitySniff
 */
abstract class AbstractCallbackCapabilitySniff extends AbstractFunctionParameterSniff {

	/**
	 * The callback checks a capability.
	 */
	protected const CHECKED = 'checked';

	/**
	 * The callback hands over to code outside this file, which may check a capability.
	 */
	protected const UNKNOWN = 'unknown';

	/**
	 * The callback does not check a capability.
	 */
	protected const UNCHECKED = 'unchecked';

	/**
	 * Functions and methods that check a capability.
	 */
	protected const CAPABILITY_FUNCTIONS = [
		'author_can',
		'current_user_can',
		'current_user_can_for_blog',
		'current_user_can_for_site',
		'has_cap',
		'is_super_admin',
		'user_can',
		'user_can_for_site',
	];

	/**
	 * WP_REST_Request methods, which read the request and never check a capability.
	 */
	protected const REQUEST_METHODS = [
		'get_body',
		'get_body_params',
		'get_file_params',
		'get_header',
		'get_headers',
		'get_json_params',
		'get_method',
		'get_param',
		'get_params',
		'get_query_params',
		'get_route',
		'get_url_params',
		'has_param',
	];

	/**
	 * Project functions or methods that check a capability, set from the ruleset.
	 *
	 * @var string[]
	 */
	public $custom_capability_functions = [];

	/**
	 * Find the function a callback value refers to.
	 *
	 * @param int $start    The first token of the value.
	 * @param int $end      The last token of the value.
	 * @param int $call_ptr The function call the callback is passed to.
	 *
	 * @return array{ptr: int|false|null, name: string} The function, closure or arrow function token and its name.
	 *                                                  The token is false when the callback is declared out of
	 *                                                  sight, and null when the value can not be read.
	 */
	protected function find_callback( int $start, int $end, int $call_ptr ): array {
		$first = $this->phpcsFile->findNext( Tokens::$emptyTokens, $start, $end + 1, true );
		if ( false === $first ) {
			return [
				'ptr'  => null,
				'name' => '',
			];
		}

		// Closures and arrow functions.
		$function = $first;
		if ( T_STATIC === $this->tokens[ $first ]['code'] ) {
			$function = $this->phpcsFile->findNext( Tokens::$emptyTokens, $first + 1, $end + 1, true ) ?: $first;
		}

		if ( \in_array( $this->tokens[ $function ]['code'], [ T_CLOSURE, T_FN ], true ) ) {
			return [
				'ptr'  => $function,
				'name' => 'closure',
			];
		}

		// A method of this class or a function, as a callable array, a string or a first-class callable.
		$value     = \trim( GetTokensAsString::compact( $this->phpcsFile, $start, $end, true ) );
		$class_ptr = Conditions::getLastCondition( $this->phpcsFile, $call_ptr, Tokens::$ooScopeTokens );
		$owner     = '(?:\$this|self::class|static::class|__CLASS__)';
		if ( \preg_match( '/^(?:array\s*\(|\[)\s*' . $owner . '\s*,\s*[\'"](\w+)[\'"]\s*,?\s*[\])]$/i', $value, $matches )
			|| \preg_match( '/^(?:\$this\s*->|self\s*::|static\s*::)\s*(\w+)\s*\(\s*\.\.\.\s*\)$/i', $value, $matches )
		) {
			$function = $this->find_function( $matches[1], $class_ptr );
		} elseif ( \preg_match( '/^(__NAMESPACE__\s*\.\s*)?[\'"]\\\\*((?:\w+\\\\+)*(\w+))[\'"]$/', $value, $string ) ) {
			// A string names a function by its fully qualified name.
			$namespace = '' === $string[1] ? '' : Namespaces::determineNamespace( $this->phpcsFile, $call_ptr );
			$name      = \preg_replace( '/\\\\+/', '\\', $string[2] );
			$function  = $this->resolve_function( '\\' . ( '' === $namespace ? '' : $namespace . '\\' ) . $name, $call_ptr );
			$matches   = [ 1 => $string[3] ];
		} elseif ( \preg_match( '/^((?:namespace\\\\|\\\\)?(?:\w+\\\\)*(\w+))\s*\(\s*\.\.\.\s*\)$/i', $value, $callable ) ) {
			$function = $this->resolve_function( $callable[1], $call_ptr );
			$matches  = [ 1 => $callable[2] ];
		} else {
			$other_class = \preg_match( '/^(?:array\s*\(|\[).+,\s*[\'"]\w+[\'"]\s*,?\s*[\])]$/is', $value )
				|| \preg_match( '/^[\'"][\w\\\\]+::\w+[\'"]$/', $value )
				|| \preg_match( '/(?:->|::)\s*\w+\s*\(\s*\.\.\.\s*\)$/', $value );

			return [
				'ptr'  => $other_class ? false : null,
				'name' => '',
			];
		}

		return [
			'ptr'  => $function,
			'name' => $matches[1] . '()',
		];
	}

	/**
	 * Check whether a function checks a capability, following calls to functions in this file.
	 *
	 * @param int $function_ptr The function, closure or arrow function token.
	 *
	 * @return string One of the CHECKED, UNKNOWN or UNCHECKED constants.
	 */
	protected function check_function( int $function_ptr ): string {
		if ( ! isset( $this->tokens[ $function_ptr ]['scope_opener'], $this->tokens[ $function_ptr ]['scope_closer'] ) ) {
			return self::UNKNOWN;
		}

		$visited = [ $function_ptr => true ];

		return $this->check_body( $function_ptr, $visited );
	}

	/**
	 * Check whether a function body checks a capability, following calls to functions in this file.
	 *
	 * @param int              $function_ptr The function, closure or arrow function token.
	 * @param array<int, bool> $visited      The functions already checked.
	 *
	 * @return string One of the CHECKED, UNKNOWN or UNCHECKED constants.
	 */
	private function check_body( int $function_ptr, array &$visited ): string {
		$class_ptr   = Conditions::getLastCondition( $this->phpcsFile, $function_ptr, Tokens::$ooScopeTokens );
		$functions   = \array_merge( self::CAPABILITY_FUNCTIONS, \array_map( 'strtolower', (array) $this->custom_capability_functions ) );
		$name_tokens = \array_merge( Tokens::$emptyTokens, [ T_STRING, T_NS_SEPARATOR, T_NAMESPACE ] );
		$result      = self::UNCHECKED;

		for ( $ptr = $this->tokens[ $function_ptr ]['scope_opener'] + 1; $ptr < $this->tokens[ $function_ptr ]['scope_closer']; $ptr++ ) {
			if ( T_STRING !== $this->tokens[ $ptr ]['code'] ) {
				continue;
			}

			// The token before the name, and the token before the whole (qualified) name.
			$next      = $this->phpcsFile->findNext( Tokens::$emptyTokens, $ptr + 1, null, true );
			$prev      = $this->phpcsFile->findPrevious( Tokens::$emptyTokens, $ptr - 1, null, true );
			$name_prev = $this->phpcsFile->findPrevious( $name_tokens, $ptr - 1, null, true );
			if ( T_OPEN_PARENTHESIS !== $this->tokens[ $next ]['code'] || \in_array( $this->tokens[ $name_prev ]['code'], [ T_FUNCTION, T_NEW ], true ) ) {
				continue;
			}

			$name = \strtolower( $this->tokens[ $ptr ]['content'] );
			if ( \in_array( $name, $functions, true ) ) {
				return self::CHECKED;
			}

			if ( \in_array( $name, self::REQUEST_METHODS, true ) ) {
				continue;
			}

			if ( \in_array( $name, [ 'call_user_func', 'call_user_func_array' ], true ) ) {
				$result = self::UNKNOWN;
				continue;
			}

			$before = $this->phpcsFile->findPrevious( Tokens::$emptyTokens, $prev - 1, null, true );

			if ( \in_array( $this->tokens[ $prev ]['code'], [ T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON ], true ) ) {
				// Methods of other objects, parents and traits are out of sight.
				$called = \in_array( \strtolower( $this->tokens[ $before ]['content'] ), [ '$this', 'self', 'static' ], true )
					? $this->find_function( $name, $class_ptr )
					: false;
				$known  = false;
			} else {
				// A global function that is not declared in this file is a WordPress or PHP function, unless it
				// was imported. A function in another namespace is out of sight.
				$written = \strtolower( GetTokensAsString::noEmpties( $this->phpcsFile, $name_prev + 1, $ptr ) );
				$called  = $this->resolve_function( $written, $ptr );
				$known   = ( '\\' . $name ) === $written || ( $written === $name && false === $this->get_imported_function( $name ) );
			}

			if ( false === $called || ! isset( $this->tokens[ $called ]['scope_opener'] ) ) {
				$result = $known ? $result : self::UNKNOWN;
				continue;
			}

			if ( isset( $visited[ $called ] ) ) {
				continue;
			}

			$visited[ $called ] = true;
			$called_result      = $this->check_body( $called, $visited );
			if ( self::CHECKED === $called_result ) {
				return self::CHECKED;
			}

			if ( self::UNKNOWN === $called_result ) {
				$result = self::UNKNOWN;
			}
		}

		return $result;
	}

	/**
	 * Find a function or method declared in this file.
	 *
	 * @param string    $name      The function name.
	 * @param int|false $class_ptr The class the method belongs to, false for a function.
	 *
	 * @return int|false The function token, false when it is not declared in this file.
	 */
	private function find_function( string $name, int|false $class_ptr ): int|false {
		$ptr = -1;
		do {
			$ptr = $this->phpcsFile->findNext( T_FUNCTION, $ptr + 1 );
		} while ( false !== $ptr
			&& ( 0 !== \strcasecmp( (string) $this->phpcsFile->getDeclarationName( $ptr ), $name )
				|| Conditions::getLastCondition( $this->phpcsFile, $ptr, Tokens::$ooScopeTokens ) !== $class_ptr )
		);

		return $ptr;
	}

	/**
	 * Find the function declared in this file that a function name refers to, the way PHP resolves it.
	 *
	 * @param string $name The name as it is written: fully qualified, qualified, relative to the namespace or unqualified.
	 * @param int    $ptr  A token in the namespace the name is written in.
	 *
	 * @return int|false The function token, false when the function is not declared in this file.
	 */
	private function resolve_function( string $name, int $ptr ): int|false {
		if ( \str_starts_with( $name, '\\' ) ) {
			return $this->find_declared_function( \substr( $name, 1 ) );
		}

		$namespace = Namespaces::determineNamespace( $this->phpcsFile, $ptr );
		$prefix    = '' === $namespace ? '' : $namespace . '\\';

		if ( 0 === \stripos( $name, 'namespace\\' ) ) {
			return $this->find_declared_function( $prefix . \substr( $name, 10 ) );
		}

		if ( \str_contains( $name, '\\' ) ) {
			return $this->find_declared_function( $prefix . $name );
		}

		$imported = $this->get_imported_function( \strtolower( $name ) );
		if ( false !== $imported ) {
			return $this->find_declared_function( $imported );
		}

		// An unqualified name falls back to the global function.
		return $this->find_declared_function( $prefix . $name ) ?: $this->find_declared_function( $name );
	}

	/**
	 * Find a function, not a method, declared in this file by its fully qualified name.
	 *
	 * @param string $name The fully qualified name, without the leading backslash.
	 *
	 * @return int|false The function token, false when it is not declared in this file.
	 */
	private function find_declared_function( string $name ): int|false {
		for ( $ptr = $this->phpcsFile->findNext( T_FUNCTION, 0 ); false !== $ptr; $ptr = $this->phpcsFile->findNext( T_FUNCTION, $ptr + 1 ) ) {
			if ( false !== Conditions::getLastCondition( $this->phpcsFile, $ptr, Tokens::$ooScopeTokens ) ) {
				continue;
			}

			$namespace = Namespaces::determineNamespace( $this->phpcsFile, $ptr );
			$declared  = ( '' === $namespace ? '' : $namespace . '\\' ) . $this->phpcsFile->getDeclarationName( $ptr );
			if ( 0 === \strcasecmp( $declared, $name ) ) {
				return $ptr;
			}
		}

		return false;
	}

	/**
	 * Find the fully qualified name of a function imported with a use statement.
	 *
	 * @param string $name The function name in lowercase.
	 *
	 * @return string|false The fully qualified name, false when the function is not imported.
	 */
	private function get_imported_function( string $name ): string|false {
		for ( $ptr = $this->phpcsFile->findNext( T_USE, 0 ); false !== $ptr; $ptr = $this->phpcsFile->findNext( T_USE, $ptr + 1 ) ) {
			if ( ! UseStatements::isImportUse( $this->phpcsFile, $ptr ) ) {
				continue;
			}

			$imports = \array_change_key_case( UseStatements::splitImportUseStatement( $this->phpcsFile, $ptr )['function'] );
			if ( isset( $imports[ $name ] ) ) {
				return $imports[ $name ];
			}
		}

		return false;
	}
}
