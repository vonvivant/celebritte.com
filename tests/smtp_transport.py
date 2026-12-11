"""Exercise actual PHP implicit TLS SMTP against a loopback-only synthetic server."""
import base64
import email
import email.policy
import os
import pathlib
import socket
import ssl
import subprocess
import tempfile
import threading

ROOT = pathlib.Path(__file__).resolve().parents[1]
PHP = os.environ.get('PHP_BIN', 'php')
checks = 0


def check(ok):
    global checks
    if not ok:
        raise AssertionError(f'check {checks + 1} failed')
    checks += 1


with tempfile.TemporaryDirectory(prefix='celeb-smtp-') as folder:
    d = pathlib.Path(folder)
    cert, key = d/'cert.pem', d/'key.pem'
    subprocess.run(['openssl','req','-x509','-newkey','rsa:2048','-nodes','-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost','-keyout',str(key),'-out',str(cert)],check=True,capture_output=True)
    context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    context.minimum_version = ssl.TLSVersion.TLSv1_2
    context.load_cert_chain(cert,key)
    # Minimal interface declaration: the production interface is checked separately by the PHP runner.
    harness = d/'send.php'
    harness.write_text('''<?php
namespace Celebritte\\Event;
interface OrganizerMailTransport {public function send(string $address,string $subject,string $body): string;}
require $argv[1];
try {
 $transport=new ImplicitTlsSmtpTransport($argv[2],(int)$argv[3],'sender@example.invalid','lab-user','lab-password',$argv[4]==='default'?null:$argv[4],3);
 echo $transport->send($argv[5],$argv[6],$argv[7]);
} catch (\\Throwable) { echo 'configuration_rejected'; }
''')
    subject = 'Celebritte · Confirmación de asistencia — aniversário'
    body = 'Olá!\n.\nInformación de prueba.\r\n'
    def exercise(mode, expected, host='localhost', trust=True, recipient='guest@example.invalid', title=subject):
        messages, errors, commands = [], [], []
        server = socket.socket(socket.AF_INET,socket.SOCK_STREAM)
        server.bind(('127.0.0.1',0)); server.listen(1); server.settimeout(5)
        port = server.getsockname()[1]
        def serve():
            try:
                conn,_ = server.accept()
                conn.settimeout(5)
                with context.wrap_socket(conn,server_side=True) as tls:
                    with tls.makefile('rb') as reader:
                        def reply(data): tls.sendall(data)
                        def read():
                            value=reader.readline(16384); commands.append(value); return value
                        reply(b'220 lab ready\r\n')
                        assert read()==b'EHLO celebritte.com\r\n'
                        if mode=='malformed': reply(b'250-lab\r\n550 wrong\r\n'); return
                        if mode=='noauth': reply(b'250 lab\r\n'); return
                        reply(b'250-lab\r\n250 AUTH LOGIN PLAIN\r\n')
                        assert read()==b'AUTH PLAIN '+base64.b64encode(b'\0lab-user\0lab-password')+b'\r\n'
                        if mode=='authfail': reply(b'535 rejected\r\n'); return
                        reply(b'235 authenticated\r\n')
                        assert read()==b'MAIL FROM:<sender@example.invalid>\r\n'; reply(b'250 sender ok\r\n')
                        assert read()==b'RCPT TO:<guest@example.invalid>\r\n'
                        if mode=='rcpt450': reply(b'450 retry\r\n'); return
                        if mode=='rcpt550': reply(b'550 rejected\r\n'); return
                        reply(b'250 recipient ok\r\n'); assert read()==b'DATA\r\n'; reply(b'354 go ahead\r\n')
                        data=b''
                        while True:
                            line=reader.readline(16384)
                            if line==b'.\r\n': break
                            if not line or len(data)>20000: raise AssertionError('missing terminator')
                            data+=line
                        messages.append(data)
                        if mode=='lost': return
                        if mode=='data450': reply(b'450 retry\r\n'); return
                        if mode=='data550': reply(b'550 rejected\r\n'); return
                        reply(b'250 queued\r\n')
            except (ssl.SSLError,TimeoutError,BrokenPipeError) as e:
                if mode not in ('untrusted','hostname','invalid'): errors.append(type(e).__name__)
            except Exception as e: errors.append(type(e).__name__+': '+str(e))
            finally: server.close()
        thread=threading.Thread(target=serve,daemon=True); thread.start()
        result=subprocess.run([PHP,str(harness),str(ROOT/'src/Event/ImplicitTlsSmtpTransport.php'),host,str(port),str(cert) if trust else 'default',recipient,title,body],capture_output=True,timeout=10)
        thread.join(6)
        check(result.returncode==0 and result.stdout.decode()==expected and not result.stderr)
        check(not thread.is_alive() and not errors)
        if mode in ('accepted','lost','data450','data550'):
            check(len(messages)==1)
            msg=email.message_from_bytes(messages[0],policy=email.policy.default)
            check(str(msg['Subject'])==subject and str(msg['To'])=='guest@example.invalid')
            check(msg.get_payload(decode=True).decode()==body.replace('\r\n','\n').replace('\n','\r\n'))
            check(not msg.defects and all(len(line)<=998 for line in messages[0].split(b'\r\n')))
        else: check(not messages)
        if mode in ('untrusted','hostname','invalid'): check(not commands)
    for mode,expected in [('accepted','accepted'),('rcpt450','transient_failure'),('rcpt550','permanent_failure'),('authfail','permanent_failure'),('noauth','permanent_failure'),('malformed','transient_failure'),('lost','uncertain'),('data450','transient_failure'),('data550','permanent_failure')]:
        exercise(mode,expected)
    exercise('untrusted','transient_failure',trust=False)
    exercise('hostname','transient_failure',host='127.0.0.1')
    exercise('invalid','permanent_failure',recipient='x@example.invalid\r\nBcc:evil@example.invalid')
    exercise('invalid','permanent_failure',title='subject\r\nBcc:evil@example.invalid')
print(f'{checks} loopback SMTP/TLS checks passed')
