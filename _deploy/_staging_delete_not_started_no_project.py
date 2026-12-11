#!/usr/bin/env python3
"""Run not-started / no-project task delete script on MilesWeb staging (dry-run or --execute)."""
import os
import sys

import paramiko

HOST = "103.174.102.70"
REMOTE_ROOT = "/var/www/workroom"
SCRIPT_REL = "_deploy/cli_delete_not_started_tasks_without_project.php"

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
LOCAL_SCRIPT = os.path.join(ROOT, SCRIPT_REL)


def main() -> int:
    execute = "--execute" in sys.argv
    password = os.environ.get("STAGING_SSH_PASSWORD")
    if not password:
        print("Set STAGING_SSH_PASSWORD to run against staging.", file=sys.stderr)
        return 2

    flags = "--execute" if execute else ""
    cmd = f"cd {REMOTE_ROOT} && php {SCRIPT_REL} {flags}".strip()

    client = paramiko.SSHClient()
    client.set_missing_host_key_policy(paramiko.AutoAddPolicy())
    client.connect(HOST, username="root", password=password, timeout=30)
    sftp = client.open_sftp()
    try:
        sftp.put(LOCAL_SCRIPT, f"{REMOTE_ROOT}/{SCRIPT_REL}")
    finally:
        sftp.close()

    _, stdout, stderr = client.exec_command(cmd, timeout=3600)
    out = stdout.read().decode()
    err = stderr.read().decode()
    code = stdout.channel.recv_exit_status()
    client.close()

    if out:
        print(out, end="" if out.endswith("\n") else "\n")
    if err:
        print(err, file=sys.stderr, end="" if err.endswith("\n") else "\n")
    return code


if __name__ == "__main__":
    raise SystemExit(main())