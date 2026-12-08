<?php
declare(strict_types=1);

namespace NicerApp;

class WebOS {
    public $path;
    public $domainConfigFolder;
    public $domainPath;

    public $err;
    public $visitorIsOnServerLAN;

    public function __construct(array $initCmd) : array {
        $this->path = realpath(__DIR__.'/../../../..');
        $this->domainConfigFolder = 'new.nicer.app';
        $this->domainPath = $this->path.'/domains/'.$this->domainConfigFolder;

        $this->visitorIsOnServerLAN = true;
        $this->err => new errorHandler([]);

        set_error_handler ($this->err->handle);

        return ['ok'=>true];
    }

    public function getSite(array $cmd) : string {
        $html = file_get_contents($this->domainPath.'/domainConfig/index.tpl');
        return $html;
    }
}
?>
