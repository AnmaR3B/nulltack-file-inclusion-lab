Log poisoning turns a file the server writes into a file the attacker controls.

Step one: get your PHP into a logged field. Here the access log records your
User-Agent verbatim:

```
127.0.0.1 - - "GET / HTTP/1.1" 200 "<?php echo file_get_contents('secret/flag04.txt'); ?>"
```

Step two: use the file-inclusion bug to include the log. PHP parses the `<?php … ?>`
you planted and runs it. The same idea works against PHP session files, which
store values you set.

:::note
In the real world this needs the web-server account to be able to read the log,
and well-run servers keep `access.log` as `root:adm 0640`, so the attack depends
on a permissions mistake. The lab uses its own writable log so you can see the
mechanism end to end.
:::
