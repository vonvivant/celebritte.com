#!/usr/bin/env python3
"""Install pinned Fontsource packages locally; never run package scripts.
Use --all to provision the full snapshot, or supply exact family IDs.
Generated files are for the isolated Studio, not a production deployment.
"""
import argparse
import json
import re
import subprocess
import tarfile
import tempfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CATALOG = ROOT / "studio/fonts/catalog.json"
STUDIO = ROOT / "studio"
ASSETS = STUDIO / "fonts-assets"
ALLOW = {"OFL-1.1", "Apache-2.0", "UFL-1.0", "MIT", "BSD-2-Clause", "BSD-3-Clause", "CC0-1.0"}
SAFE_ID = re.compile(r"^[a-z0-9-]+$")
SAFE_FILE = re.compile(r"^[a-zA-Z0-9_.-]+\.(?:woff2|woff)$")
VERSION = re.compile(r"^\d+\.\d+\.\d+$")

def install(entry):
    id_ = entry["id"]
    package = entry["package"]
    version = entry["version"]
    if not SAFE_ID.fullmatch(id_) or package not in ("@fontsource/"+id_, "@fontsource-variable/"+id_) or not VERSION.fullmatch(version):
        raise ValueError("invalid pinned package")
    with tempfile.TemporaryDirectory() as tmp:
        out = subprocess.run(["npm","pack","--ignore-scripts","--json","--pack-destination",tmp,package+"@"+version], check=True, capture_output=True, text=True, timeout=240)
        packed = json.loads(out.stdout)[0]
        filename = Path(packed["filename"]).name
        with tarfile.open(Path(tmp)/filename, "r:gz") as tar:
            members = {m.name:m for m in tar.getmembers() if m.isfile()}
            def read(name):
                m = members["package/"+name]
                if m.size > 32*1024*1024:
                    raise ValueError("oversized member")
                return tar.extractfile(m).read()
            meta = json.loads(read("metadata.json"))
            pkg = json.loads(read("package.json"))
            if pkg["name"] != package or pkg["version"] != version or meta["id"] != id_:
                raise ValueError("package identity mismatch")
            license_type = meta.get("license",{}).get("type")
            if license_type not in ALLOW:
                raise ValueError("license needs review: "+str(license_type))
            license_names = sorted(n for n in members if re.fullmatch(r"package/(?:LICENSE|OFL|UFL)(?:\.txt|\.md)?",n,re.I))
            if not license_names:
                raise ValueError("missing license text")
            # Static weights/styles each have a CSS file. Variable-only packages use index.css.
            css_names = sorted(n for n in members if re.fullmatch(r"package/\d{3}(?:-italic)?\.css",n))
            if not css_names:
                css_names = ["package/index.css"]
            faces = []
            files = {}
            for name in css_names:
                css = read(name.removeprefix("package/")).decode("utf-8")
                for face in re.findall(r"@font-face\s*\{([^{}]+)\}",css):
                    declarations = {}
                    for part in face.split(";"):
                        if ":" in part:
                            k,v = part.split(":",1)
                            declarations[k.strip()] = v.strip()
                    if not {"font-family","src","font-style","font-weight"} <= declarations.keys():
                        raise ValueError("incomplete font-face")
                    srcs = []
                    for url in re.findall(r"url\(([^)]+)\)",declarations["src"]):
                        url = url.strip().strip("'\"")
                        if not url.startswith("./files/") or not SAFE_FILE.fullmatch(url[8:]):
                            raise ValueError("unexpected font URL")
                        fn = url[8:]
                        if fn not in files:
                            files[fn] = read("files/"+fn)
                        srcs.append("url('./files/"+fn+"') format('"+("woff2" if fn.endswith(".woff2") else "woff")+"')")
                    if not srcs:
                        raise ValueError("no local font files")
                    style = declarations["font-style"]
                    weight = declarations["font-weight"]
                    urange = declarations.get("unicode-range","")
                    if style not in ("normal","italic","oblique") or not re.fullmatch(r"\d{1,4}(?:\s+\d{1,4})?",weight):
                        raise ValueError("unsupported font descriptors")
                    if urange and not re.fullmatch(r"[Uu+0-9A-Fa-f?,\s-]+",urange):
                        raise ValueError("invalid unicode range")
                    faces.append("@font-face{font-family:'Celebritte-"+id_+"';font-style:"+style+";font-weight:"+weight+";font-display:swap;src:"+",".join(srcs)+(";"+"unicode-range:"+urange if urange else "")+";}")
            if not faces:
                raise ValueError("no supported font faces")
            dest = ASSETS/id_
            (dest/"files").mkdir(parents=True,exist_ok=True)
            for fn,data in files.items():
                (dest/"files"/fn).write_bytes(data)
            (dest/"font.css").write_text("\n".join(dict.fromkeys(faces))+"\n",encoding="utf-8")
            for n in license_names:
                (dest/Path(n).name).write_bytes(read(n.removeprefix("package/")))
            receipt = {"id":id_,"family":meta["family"],"package":package,"version":version,"license":license_type,"integrity":packed.get("integrity"),"faces":len(faces)}
            (dest/"receipt.json").write_text(json.dumps(receipt,ensure_ascii=False,indent=2)+"\n",encoding="utf-8")

def build_preview(entries):
    installed={}
    for id_,entry in entries.items():
        dest=ASSETS/id_
        try:
            r=json.loads((dest/"receipt.json").read_text(encoding="utf-8"))
            if r["package"]==entry["package"] and r["version"]==entry["version"] and r["license"] in ALLOW and (dest/"font.css").is_file():
                installed[id_]=r["family"]
        except (OSError,ValueError,KeyError):
            pass
    html=(STUDIO/"pilot.html").read_text(encoding="utf-8")
    marker="const installedFonts=/*FONT_INSTALL_MANIFEST*/{};"
    if html.count(marker)!=1:
        raise ValueError("manifest marker mismatch")
    # JSON injection cannot terminate the inline script, even if upstream metadata is malformed.
    manifest=json.dumps(installed,ensure_ascii=True).replace("<",r"\u003c")
    html=html.replace(marker,"const installedFonts="+manifest+";")
    html=html.replace("style-src 'unsafe-inline'; img-src data:;","style-src 'unsafe-inline' 'self'; font-src 'self'; img-src data:;",1)
    (STUDIO/"fonts-preview.html").write_text(html,encoding="utf-8")
    print("Installed in generated preview:",len(installed),"/",len(entries))

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("ids",nargs="*")
    parser.add_argument("--all",action="store_true")
    args=parser.parse_args()
    entries={e["id"]:e for e in json.loads(CATALOG.read_text(encoding="utf-8"))["entries"]}
    if args.all and args.ids:
        parser.error("choose --all or IDs")
    selected=sorted(entries) if args.all else args.ids
    if any(id_ not in entries for id_ in selected):
        parser.error("unknown font ID")
    failures=[]
    for id_ in selected:
        try:
            install(entries[id_])
            print("OK",id_,flush=True)
        except Exception as exc:
            failures.append(id_)
            print("FAILED",id_,str(exc),flush=True)
    build_preview(entries)
    if failures:
        print("Not installed:",", ".join(failures))
        raise SystemExit(1)

if __name__=="__main__":
    main()
