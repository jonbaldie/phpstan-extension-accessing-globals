<?php
function gaps(): void {
    echo time();              // control IN
    echo date('Y');           // control IN (time category)
    echo sleep(1);            // time/delay
    echo usleep(1000);        // time/delay
    echo fputcsv(STDOUT, []); // filesystem write, sibling fwrite/fput? fgetcsv IN
    echo setrawcookie('c','v'); // header counterpart, setcookie IN
    echo header_remove('X-A');  // header counterpart, header IN
    echo http_response_code(404); // header state, header IN
    echo session_write_close();   // session, session_start IN
    echo popen('ls', 'r');        // process, exec/passthru IN
    echo get_defined_vars();      // global state introspection
    echo strlen('x');             // pure control - must NOT flag
    echo strtoupper('x');         // pure control
}
