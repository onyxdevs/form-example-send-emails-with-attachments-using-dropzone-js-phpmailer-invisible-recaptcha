# Form example: send emails with attachments using Dropzone.js, PHPMailer and Google's invisible reCAPTCHA

A complete project planner form: custom styled controls, drag and drop file uploads with Dropzone.js, and PHP code that checks the files and sends the form with its attachments by email, using PHPMailer, after Google has confirmed the invisible reCAPTCHA.

**Read the [full article](https://onyxdev.net/snippets-item/form-example-send-emails-with-attachments-using-dropzone-js-phpmailer/) on [**Onyxdev**](https://onyxdev.net/), or [view the demo](https://onyxdev.net/files/battlefield/javascript/form-example-send-emails-with-attachments-using-dropzone-js-phpmailer-invisible-recaptcha/)**

**If you downloaded this example before, please replace it.** The old `file-upload.php` has `$delete_file = 0;` near the top. It trusted the file names and the paths that the browser sends, and `send_form.php` did too, and that is not safe on a real website. Take all the files from here, put your settings and your keys in again, and have a look in your uploads folder for files you don't know.

Don't you need the reCAPTCHA? Here is [the same form without it](https://github.com/onyxdevs/form-example-send-emails-with-attachments-using-dropzone-js-phpmailer).

## Features:

-   Dropzone.js fully configured, with a delete function and all messages ready to translate.
-   The server checks what is really inside a file, not only its extension, and its size.
-   Every file gets a new name with a long random key, and only the visitor who uploaded it can delete it or send it.
-   PHPMailer code that sends the form to you with the uploaded files, and a reply goes straight to the visitor.
-   The files get deleted from the server when the email is sent.
-   Nothing gets sent without a clear yes from Google's reCAPTCHA.

## Setup

You need PHP 7.4 or newer with the `fileinfo` extension, and an email account that can send with SMTP.

1.  Copy the files to your server. PHP has to be able to write in `uploads`.
2.  Put your email settings and the address that receives the form at the top of `send_form.php`. You can get the settings from your mail provider.
3.  Put your site key in `assets/js/scripts.js` and your secret key in `send_form.php`.

To try it on your computer, run `php -S localhost:8000` in the folder and open `http://localhost:8000`.

## Before you use it on a real website

-   `uploads/.htaccess` lets nobody open or run anything in the uploads folder from the web. Apache and LiteSpeed read it; on nginx, deny the folder in the server's config. To check it, open any file of that folder in your browser: the answer has to be 403.
-   PHP has its own limits, `upload_max_filesize` and `post_max_size`. They have to be at least as big as `maxFilesize` in `scripts.js`.
-   The random name of a file is also the key to delete it or send it. So don't show these names to anybody else, and keep the uploads folder closed.
-   When a visitor uploads a file and leaves without sending the form, it stays in the uploads folder. Clean it from time to time.

## Credits

[Dropzone.js](https://www.dropzone.dev/)<br />
[PHPMailer](https://github.com/PHPMailer/PHPMailer), with its own license in `phpMailer/LICENSE`<br />
[Google reCAPTCHA](https://developers.google.com/recaptcha/docs/invisible)<br />
[jQuery](https://jquery.com/)<br />
[Font Awesome](https://fontawesome.com/)<br />
[Open Sans font](https://fonts.google.com/specimen/Open+Sans)
