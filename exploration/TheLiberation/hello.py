"""A .py at the root of TheLiberation: it runs on the Python in @liberation/.
  hello.py                    says which Python runs it
  hello.py runite             calls the runite back with the PHP in @liberation/
  hello.py relay <hops> <trail>   one hop of the PHP ⇄ Python relay (case 3)"""
import json
import os
import subprocess
import sys

root = os.path.dirname(os.path.abspath(__file__))
liberation = os.path.join(root, "@liberation")
here = os.path.abspath(sys.executable)
liberated = here.startswith(liberation)


def php_of_liberation():
    with open(os.path.join(liberation, "liberation.json"), encoding="utf-8") as file:
        version = json.load(file).get("php", {}).get("version", "")
    folder = os.path.join(liberation, "php@" + version)
    return os.path.join(folder, "php.exe" if os.path.exists(os.path.join(folder, "php.exe")) else "php")


def runite(*args):
    env = dict(os.environ, NO_COLOR="1")
    answer = subprocess.run([php_of_liberation(), os.path.join(root, "cast"), *args],
                            capture_output=True, text=True, env=env, cwd=root)
    lines = [line for line in answer.stdout.strip().splitlines() if "Version=" not in line]
    return (lines[0] if lines else "(no answer)"), answer.returncode


args = sys.argv[1:]
if args[:1] == ["relay"]:
    hops = int(args[1]) if len(args) > 1 else 0
    mark = "python " + sys.version.split()[0] + ("@liberation" if liberated else "@system")
    trail = ((args[2] + " > ") if len(args) > 2 and args[2] else "") + mark
    if hops <= 0:
        print(trail)
    else:
        print(runite("relay", "--hops=" + str(hops - 1), "--trail=" + trail)[0])
    sys.exit(0)

print("hello from python", sys.version.split()[0])
print("python:", here)
print("liberated:", "yes" if liberated else "no")
if "runite" in args:
    line, code = runite("hello", "--name=python")
    print("runite:", line, "| exit", code)
