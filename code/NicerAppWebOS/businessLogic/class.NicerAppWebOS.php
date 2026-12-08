<?php
declare(strict_types=1);

namespace NicerApp;

class WebOS {
    public $path;
    public $domainConfigFolder;
    public $domainPath;

    public $err;
    public $visitorIsOnServerLAN;

    public function __construct(array $initCmd) {
        // init the basics
        $this->path = realpath(__DIR__.'/../../..');
        $this->domainConfigFolder = 'new.nicer.app';
        $this->domainPath = $this->path.'/domains/'.$this->domainConfigFolder;

        $this->visitorIsOnServerLAN = true;

        // init the error handler
        $err = new errorHandler([]);
        $this->err = $err;

        set_error_handler([$this->err, 'handle']);
        set_exception_handler(function (\Throwable $e) use ($err) {
            $err->handle(E_ERROR, get_class($e).': '.$e->getMessage(), $e->getFile(), $e->getLine());
        });
        register_shutdown_function(function () use ($err) {
            $x = error_get_last();
            if ($x && in_array($x['type'], [E_PARSE, E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $err->handle($x['type'], $x['message'], $x['file'], $x['line']);
            }
        });
    }

    public function getSite(array $cmd) : string {
        $html = file_get_contents($this->domainPath.'/domainConfig/index.tpl');
        if ($html === false) {
            throw new \RuntimeException('Cannot read index.tpl for '.$this->domainConfigFolder);
        }
        return $html;    }
}
?>
