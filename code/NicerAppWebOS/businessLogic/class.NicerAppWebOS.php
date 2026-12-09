<?php
declare(strict_types=1);

namespace NicerApp;

class WebOS {
    public $cn;
    public $path;
    public $domainConfigFolder;
    public $domainPath;

    public $cssFiles;
    public $javascriptFiles;

    public $err;
    public $visitorIsOnServerLAN;

    public function __construct(array $constructCmd) {
        // init the basics
        $this->cn = '\NicerApp\WebOS';
        $this->path = realpath(__DIR__.'/../../..');
        //var_dump (__DIR__); var_dump ($this->path); exit;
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
    public function init(array $initCmd) {
        // init the rest
        $rp_domain = $this->domainPath.'/domainConfig';
        $this->cssFiles = [
            [ 'indexFile' => $rp_domain.'/index.css.json', 'type' => 'css' ],
            [ 'files' => $this->getVividButtonCSSfiles(), 'type' => 'css' ] //already included in "indexFile".
        ];
        $this->javascriptFiles = [
            [ 'indexFile' => $rp_domain.'/index.javascripts.json', 'type' => 'javascript' ]//,
            //[ 'indexFile' => $rp_domain.'/index.customerJavascripts.json', 'type' => 'javascript' ],
            //[ 'files' => $this->getVividButtonJavascriptFiles(), 'type' => 'javascript' ] // already included in "indexFile"
        ];

    }

    public function getSite(array $cmd) : string {
        $javascriptLinks = $this->getLinks ($this->javascriptFiles);
        $cssLinks = $this->getLinks ($this->cssFiles);
        $cssFromDatabases = '<style class="naCSSfromDatabases"></style>';

        $searchReplaceEntries = [
            [ 'search' => '{$javascripts}', 'content' => $javascriptLinks ],
            [ 'search' => '{$cssFromDisk}', 'content' => $cssLinks ],
            [ 'search' => '{$cssFromDatabases}', 'content' => $cssFromDatabases ],
        ];

        $p = $this->domainPath.'/domainConfig/index.tpl';
        $html = file_get_contents($p);
        if ($html === false) {
            throw new \RuntimeException('\NicerApp\WebOS->getSite('.json_encode($cmd).') : Cannot read "'.$p.'".');
        }

        foreach ($searchReplaceEntries as $i => $srRec) {
            $html = str_replace($srRec['search'], $srRec['content'], $html);
        }
        return $html;
    }





    // *** Helpers


    public function getLinks ($files) {
        $lines = '';
        //echo '<pre>'; var_dump ($files); die();
        foreach ($files as $idx => $fileRec) {
            if (array_key_exists('indexFile', $fileRec)) {
                $indexFilepath = $fileRec['indexFile'];
                $filesRaw = file_get_contents($indexFilepath);
                if (!$filesRaw) {
                    echo $this->cn.'::getLinks('.json_encode($files).') : Could not read "'.$indexFilepath.'".';
                    exit;
                } else {
                    $files2 = json_decode ($filesRaw);
                    checkForJSONerrors ($filesRaw, $indexFilepath, '"null"');
                }
            } else if (array_key_exists('files', $fileRec)) {
                $files2 = $fileRec['files'];
            }
            $indexType = $fileRec['type'];

            switch ($indexType) {
                case 'css': $lineSrc = "\t".'<link type="text/css" rel="StyleSheet" href="{$src}?c={$changed}">'."\r\n"; break;
                case 'javascript': $lineSrc = "\t".'<script type="text/javascript" src="{$src}?c={$changed}"></script>'."\r\n"; break;
            };

            //echo '<pre>'; var_dump ($files2); var_dump ($this->path); echo '</pre>';

            foreach ($files2 as $idx => $file) {
                //$file = str_replace ('apps/{$domain}', 'apps/'.$this->viewsMID, $file);
                //$file = str_replace ('apps/'.$this->domainFolder, 'apps/'.$this->viewsMID, $file);
                $file = str_replace ('{$domain}', $this->domainConfigFolder, $file);
                if (strpos($file,'{$webPath}')!==false) {
                    $file = str_replace ('{$webPath}', $this->domainPath, $file); // hack from v6 into v7.
                } elseif (strpos($file,'{$domainPath}')!==false) {
                    $file = str_replace ('{$domainPath}', $this->domainPath.'/domainConfig', $file);
                } else {
                }

                if (file_exists($file)) {
                    //echo '<pre style="width:fit-content;background:green;color:yellow;border-radius:10px;padding:10px;margin:10px;">'.$file.'<br/>'; var_dump (file_exists($file)); echo '</pre>';
                } else {
                    echo '<pre style="width:fit-content;background:red;color:white;border-radius:10px;padding:10px;margin:10px;">'.$file.'<br/>'; var_dump (file_exists($file)); echo '</pre>';
                };
                //var_dump($this->path);var_dump($file);var_dump($fp); die();
                if (file_exists($file)) {
                    $url = str_replace ($_SERVER['DOCUMENT_ROOT'], '', $file);
                    $url = str_replace ($this->path,'',$url);
                    $url = str_replace ($this->domainPath,'',$url);
                    $url = str_replace (realpath($this->path.'/..'),'',$url);
                    if (substr($url,0,1)!=='/') $url = '/'.$url;

                    //if (strpos($file,'index.css')!==false) { echo '<pre>'; var_dump ($file); echo PHP_EOL; var_dump ($url); echo '</pre>'; };
                    if (strpos($url, 'zingtouch')!==false) $lineSrc = "\t".'<script type="module"> import { ZingTouch } from \'{$src}?c={$changed}\';</script>'."\r\n"; else {
                        switch ($indexType) {
                            case 'css': $lineSrc = "\t".'<link type="text/css" rel="StyleSheet" href="{$src}?c={$changed}">'."\r\n"; break;
                            case 'javascript': $lineSrc = "\t".'<script type="text/javascript" src="{$src}?c={$changed}"></script>'."\r\n"; break;
                        };

                    }
                    $search = [ '{$src}', '{$changed}' ];
                    $replace = [ $url, date('Ymd_His', filemtime($file)) ];
                    $lines .= str_replace ($search, $replace, $lineSrc);
                } else {
                    $errMsg = '<p>File "'.$file.'" is missing, referenced from <span class="naCMS_getLinksFileRec">'.json_encode($fileRec).'</span>.</p>';
                    echo $errMsg;
                    //backtrace();
                    //echo '<pre>'; echo json_encode(debug_backtrace(),JSON_PRETTY_PRINT); echo '</pre>';
                    trigger_error ($errMsg, E_USER_NOTICE);
                }
            }
        }
        //echo '<pre>'; var_dump ($files2); echo '</pre><pre>'; var_dump (htmlentities($lines)); echo '</pre>'; die();
        return $lines;
    }


    public function getVividButtonCSSfiles () {
        $path = $this->domainPath.'/code/NicerAppWebOS/businessLogic/vividUserInterface/v6.y.z/2D/button-4.2.0';
        //echo 't831:'; var_dump ($path); exit;
        if (!file_exists($path)) {
            $msg = $this->cn.'->getVividButtonCSSfiles() : $path='.$path.' does not exist.'.PHP_EOL.json_encode(debug_backtrace(),JSON_PRETTY_PRINT);
            trigger_error ($msg, E_USER_WARNING);
            echo $msg;
            exit();
        }

        $files = getFilePathList ($path, false, '/btn_.*\.css/', null, array('file'), 1, 1, true)['files'];
        foreach ($files as $idx => $file) {
            $files[$idx] = str_replace($this->domainPath, '', $file['realPath']);
        }
        sort($files);
        return array_merge ([ '{$webPath}/code/NicerAppWebOS/businessLogic/vividUserInterface/v6.y.z/2D/button-4.2.0/themes.css' ], $files);
    }


    public function getVividButtonJavascriptFiles () {
        $path = $this->path.'/code/NicerAppWebOS/businessLogic/vividUserInterface/v6.y.z/2D/button-4.2.0';
        if (!file_exists($path)) {
            $msg = $this->cn.'->getVividButtonCSSfiles() : $path='.$path.' does not exist.';
            trigger_error ($msg, E_USER_WARNING);
            echo $msg;
            exit();
        }

        $files = getFilePathList ($path, false, '/btn_.*\.source\.js/', null, array('file'), 1, 1, true)['files'];
        foreach ($files as $idx => $file) {
            $files[$idx] = str_replace($this->path, '', $file);
        }
        sort ($files);
        return $files;
    }


}
?>
