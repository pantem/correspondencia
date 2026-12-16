<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disco privado de certificados
    |--------------------------------------------------------------------------
    |
    | Los contenedores PKCS#12 (.p12/.pfx) se guardan fuera de public/ en un
    | disco privado. En despliegues con almacenamiento efímero (Render), usar
    | el mismo disco persistente (S3/R2) configurado para los documentos.
    |
    */

    'disk' => env('CERTIFICADOS_DISK', env('FILESYSTEM_DISK', 'local')),

    /*
    |--------------------------------------------------------------------------
    | Vigencia y avisos
    |--------------------------------------------------------------------------
    */

    'dias_vigencia' => (int) env('CERTIFICADOS_DIAS_VIGENCIA', 365),

    'dias_aviso_vencimiento' => (int) env('CERTIFICADOS_DIAS_AVISO', 30),

    /*
    |--------------------------------------------------------------------------
    | Criptografía
    |--------------------------------------------------------------------------
    |
    | OpenSSL se usa de forma nativa; no se agregan dependencias. En algunos
    | entornos Windows es necesario indicar la ruta del openssl.cnf.
    |
    */

    'key_bits' => (int) env('CERTIFICADOS_KEY_BITS', 2048),

    'openssl_config' => env('CERTIFICADOS_OPENSSL_CONFIG'),

];
