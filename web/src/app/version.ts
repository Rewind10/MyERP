/**
 * Versione dell'applicazione front-end.
 *
 * Unica fonte: il campo "version" di web/package.json, iniettato da Vite al momento
 * della compilazione (vite.config.ts). Schema: 0.<passo della roadmap>.<correzione>,
 * fino alla 1.0.0 del rilascio della demo (CHANGELOG.md).
 */
export const APP_VERSION: string = __APP_VERSION__
