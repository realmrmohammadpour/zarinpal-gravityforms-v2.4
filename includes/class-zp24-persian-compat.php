<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Translate the payment event for the two incompatible Persian GF listeners only. */
final class ZP24_Persian_Compat {
    const HOOK = 'gform_post_payment_action';

    private static function listener_kind( $callback ) {
        if ( ! is_array( $callback ) || ! isset( $callback[0], $callback[1] ) || ! is_object( $callback[0] ) ) {
            return '';
        }
        try {
            if ( is_a( $callback[0], 'GFPersian_Snippets' ) && 'send_payment_status_notification' === $callback[1] ) {
                $method = new ReflectionMethod( $callback[0], $callback[1] );
                $params = $method->getParameters();
                $type   = isset( $params[1] ) ? $params[1]->getType() : null;
                if ( $method->isPublic() && $type instanceof ReflectionNamedType && 'string' === $type->getName() ) {
                    return 'notification';
                }
            }

            // In 3.0.4 the sender's untyped action goes straight to a string-only consumer.
            if ( 'GFPersian_SMS_Sender' === get_class( $callback[0] ) && 'post_payment_action' === $callback[1]
                && defined( 'GF_PERSIAN_VERSION' ) && '3.0.4' === GF_PERSIAN_VERSION
                && is_callable( array( 'GFPersian_SMS', 'get_notifications' ) ) ) {
                $consumer = new ReflectionMethod( 'GFPersian_SMS', 'get_notifications_to_send' );
                $params   = $consumer->getParameters();
                $type     = isset( $params[0] ) ? $params[0]->getType() : null;
                $args     = ( new ReflectionMethod( $callback[0], $callback[1] ) )->getParameters();
                if ( isset( $args[1] ) && ! $args[1]->hasType() && $type instanceof ReflectionNamedType && 'string' === $type->getName() ) {
                    return 'sms';
                }
            }
        } catch ( ReflectionException $exception ) {
            return '';
        }
        return '';
    }

    /** Avoid the sender's draft creation when there is no active SMS for this event. */
    private static function has_sms( $entry, $event ) {
        $form = GFAPI::get_form( rgar( $entry, 'form_id' ) );
        if ( ! is_array( $form ) ) {
            throw new RuntimeException( 'Cannot determine SMS configuration.' );
        }
        foreach ( GFPersian_SMS::get_notifications( $event, $form ) as $notification ) {
            if ( ! isset( $notification['isActive'] ) || $notification['isActive'] ) {
                return true;
            }
        }
        return false;
    }

    public static function run( callable $operation, $entry_id = 0 ) {
        global $wp_filter;
        $hook = $wp_filter[ self::HOOK ] ?? null;
        if ( ! ( $hook instanceof WP_Hook ) ) {
            return $operation();
        }

        // Retain original keys and order, including callbacks sharing the same priority.
        $replaced = array();
        try {
            foreach ( $hook->callbacks as $priority => $callbacks ) {
                foreach ( $callbacks as $key => $registered ) {
                    $original = $registered['function'];
                    $kind = self::listener_kind( $original );
                    if ( '' === $kind || (int) $registered['accepted_args'] < 2 ) {
                        continue;
                    }
                    $adapter = static function ( $entry, $action = null ) use ( $original, $kind, $entry_id ) {
                        if ( $entry_id && ( ! is_array( $entry ) || (int) rgar( $entry, 'id' ) !== (int) $entry_id ) ) {
                            return call_user_func( $original, $entry, $action );
                        }
                        $event = is_array( $action ) ? ( $action['type'] ?? null ) : $action;
                        if ( ! is_array( $entry ) || ! in_array( $event, array( 'complete_payment', 'fail_payment' ), true ) ) {
                            return;
                        }
                        if ( 'sms' === $kind && ! self::has_sms( $entry, $event ) ) {
                            return;
                        }
                        call_user_func( $original, $entry, $event );
                    };
                    $replaced[] = array( $priority, $key, $original, $adapter );
                    $hook->callbacks[ $priority ][ $key ]['function'] = $adapter;
                }
            }
            return $operation();
        } finally {
            foreach ( $replaced as $item ) {
                list( $priority, $key, $original, $adapter ) = $item;
                // Respect any removals or replacements made by other plugins while handling the action.
                if ( ( $hook->callbacks[ $priority ][ $key ]['function'] ?? null ) === $adapter ) {
                    $hook->callbacks[ $priority ][ $key ]['function'] = $original;
                }
            }
        }
    }
}
