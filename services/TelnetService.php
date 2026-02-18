<?php

class TelnetService {

    private $fp;
    private $prompt = '#';

    public function connect($ip, $user, $pass) {

        $this->fp = fsockopen($ip, 23, $errno, $errstr, 10);
        if (!$this->fp) {
            throw new Exception("Telnet gagal: $errstr ($errno)");
        }

        stream_set_timeout($this->fp, 2);

        $this->readUntil(['Username:', 'login:']);
        $this->send($user);

        $this->readUntil(['Password:']);
        $this->send($pass);

        $this->readUntil($this->prompt);

        $this->send("enable");
        $this->readUntil($this->prompt);

        $this->send("terminal length 0");
        $this->readUntil($this->prompt);
    }

    public function send($cmd) {
        fwrite($this->fp, $cmd . "\n");
    }

    public function readUntil($expect) {

        $output = '';
        $expectList = (array)$expect;

        stream_set_timeout($this->fp, 2);

        while (!feof($this->fp)) {
            $chunk = fread($this->fp, 4096);
            if ($chunk === false || $chunk === '') break;

            $output .= $chunk;

            foreach ($expectList as $e) {
                if (strpos($output, $e) !== false) {
                    return $output;
                }
            }
        }
        return $output;
    }

    // alias supaya file lain tidak error
    public function readUntilPrompt($prompt = '#') {
        return $this->readUntil($prompt);
    }

    public function clearBuffer() {

        stream_set_timeout($this->fp, 0, 200000);

        while (true) {
            $chunk = fread($this->fp, 4096);
            if ($chunk === false || $chunk === '') break;
            usleep(100000);
        }
    }

    public function close() {
        if ($this->fp) {
            fclose($this->fp);
            $this->fp = null;
        }
    }
}
