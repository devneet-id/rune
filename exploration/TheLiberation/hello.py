"""A .py at the root of TheLiberation: it runs on the Python in @liberation/,
and with the argument `runite` it calls the runite back with the PHP in @liberation/."""
import json
import os
import subprocess
import sys

root = os.path.dirname(os.path.abspath(__file__))
liberation = os.path.join(root, "@liberation")
here = os.path.abspath(sys.executable)

print("hello from python", sys.version.split()[0])
print("python:", here)
print("liberated:", "yes" if here.startswith(liberation) else "no")

if "runite" in sys.argv[1:]:
    with open(os.path.join(liberation, "liberation.json"), encoding="utf-8") as file:
        version = json.load(file).get("php", {}).get("version", "")
    folder = os.path.join(liberation, "php@" + version)
    php = os.path.join(folder, "php.exe" if os.path.exists(os.path.join(folder, "php.exe")) else "php")
    env = dict(os.environ, NO_COLOR="1")
    answer = subprocess.run([php, os.path.join(root, "cast"), "hello", "--name=python"],
                            capture_output=True, text=True, env=env, cwd=root)
    print("runite:", answer.stdout.strip().splitlines()[0] if answer.stdout.strip() else "(no answer)", "| exit", answer.returncode)
