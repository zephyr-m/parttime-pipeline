{ pkgs ? import <nixpkgs> {} }:

pkgs.mkShell {
  packages = [
    pkgs.php83
    pkgs.php83Packages.composer
    pkgs.postgresql
    pkgs.nodejs_24
  ];
}

