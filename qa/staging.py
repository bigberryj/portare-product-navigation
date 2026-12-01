#!/usr/bin/env python3
"""Explicit isolated-staging transport; no credentials printed or packaged."""
import argparse, base64, hashlib, io, json, os, pathlib, subprocess, tarfile, time
ROOT=pathlib.Path(__file__).resolve().parents[1]
CLI=pathlib.Path.home()/'.railway/bin/railway'
WP='php /usr/local/bin/wp --path=/var/www/html --allow-root --skip-plugins --skip-themes'
PLUGIN='/var/www/html/wp-content/plugins/portare-product-navigation'
PRIVATE=pathlib.Path.home()/'.local/share/portare-backups/product-navigation'
def remote(command,data=None):
    p=subprocess.run([str(CLI),'ssh','-p','66d5f189-f54a-4c5e-b07a-3c551d4fa44a','-e','1ce1855c-2ecd-424b-8069-6dc846604d62','-s','liveedge-web','--',command],input=data,capture_output=True,timeout=180)
    if p.returncode: raise RuntimeError('Railway SSH failed: '+p.stderr.decode()[-1500:])
    return p.stdout

def guard():
    home=remote(WP+' option get home').decode().strip().splitlines()[-1]
    env=remote(WP+' config get WP_ENVIRONMENT_TYPE').decode().strip().splitlines()[-1]
    assert home=='https://portare.up.railway.app' and env=='staging', 'Target mismatch'
    print('Verified isolated Portare staging')

def private_write(name,data):
    PRIVATE.mkdir(mode=0o700,parents=True,exist_ok=True);os.chmod(PRIVATE,0o700)
    p=PRIVATE/name
    fd=os.open(p,os.O_WRONLY|os.O_CREAT|os.O_EXCL,0o600)
    with os.fdopen(fd,'wb') as f:f.write(data)
    return p

def snapshot(label):
    data=(ROOT/'qa/snapshot.php').read_bytes();target='/tmp/ppn-snapshot.php'
    remote('cat > '+target,data)
    assert hashlib.sha256(data).hexdigest() in remote('sha256sum '+target).decode()
    try: raw=remote(WP+' eval-file '+target+' --use-include')
    finally: remote('rm -f '+target)
    obj=json.loads(raw.decode().split('PPN_JSON:',1)[1].splitlines()[0])
    p=private_write(label+'.json',json.dumps(obj,indent=2).encode())
    print('Snapshot:',p,'protected posts/templates:',len(obj['content']),'main pages:',len(obj['pages']))
    return obj

def deploy():
    # New installation only: fail rather than overwrite an existing plugin.
    remote('test ! -e '+PLUGIN)
    files=['portare-product-navigation.php','assets/navigation.css','assets/navigation.js','README.md','LICENSE']
    buf=io.BytesIO()
    with tarfile.open(fileobj=buf,mode='w:gz') as tar:
        for name in files: tar.add(ROOT/name,arcname='portare-product-navigation/'+name)
    data=buf.getvalue();private_write('candidate-'+str(time.time_ns())+'.tgz',data)
    tmp='/tmp/ppn-candidate.tgz';remote('cat > '+tmp,data)
    assert hashlib.sha256(data).hexdigest() in remote('sha256sum '+tmp).decode()
    remote('set -e; stage=$(mktemp -d /tmp/ppn-stage.XXXXXX); tar -xzf '+tmp+' -C "$stage"; php -l "$stage/portare-product-navigation/portare-product-navigation.php"; test ! -e '+PLUGIN+'; cp -a "$stage/portare-product-navigation" '+PLUGIN+'; chown -R nobody:nogroup '+PLUGIN+'; rm -rf "$stage"; rm -f '+tmp)
    for name in files:
        assert hashlib.sha256((ROOT/name).read_bytes()).hexdigest() in remote('sha256sum '+PLUGIN+'/'+name).decode(),name
    print(remote(WP+' plugin activate portare-product-navigation').decode())
    print(remote(WP+' plugin get portare-product-navigation --fields=name,status,version --format=json').decode())
    print('Verified installed hashes:',len(files))

if __name__=='__main__':
    ap=argparse.ArgumentParser();ap.add_argument('action',choices=['before','after','deploy']);args=ap.parse_args();guard()
    if args.action=='deploy':deploy()
    else:
        obj=snapshot(args.action)
        if args.action=='after':
            before=json.loads((PRIVATE/'before.json').read_text())
            assert before==obj,'Protected content or menu changed; inspect delta (do not restore blindly)'
            print('PASS protected content, templates and entire menu unchanged')
