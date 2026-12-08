<?php
declare(strict_types=1);

namespace NicerApp;

class errorHandler {
    public function __construct (array $initCmd) : array {
        return ['ok'=>true];
    }

    public function handle ($errno, $errstr, $errfile, $errline) {
        global $na;
        if ($na->visitorIsOnServerLAN) {
            $dbg = [
                'errno' => $errno,
                'errstr' => $errstr,
                'errfile' => $errfile,
                'errline' => $errline
            ];
            {
                echo '<div class="naErrorInfo">'; echo json_encode($dbg, JSON_PRETTY_PRINT);
                // Get a clean, memory-friendly backtrace
                $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

                // Remove the error-handler frame itself
                array_shift($trace);

                    echo '<div class="naErrorTrace">';
                    echo json_encode($trace, JSON_PRETTY_PRINT);
                    echo '</div>';
                echo '</div>';
            }
        }

    }
}
?>
