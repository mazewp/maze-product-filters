import fs from 'node:fs';
import net from 'node:net';
import path from 'node:path';

/**
 * Write the Vite server origin to the marker read by Illuminate Maze's PHP Vite service.
 *
 * @param {{ hotFile: string }} options Absolute marker path, normally `<plugin>/public/hot`.
 */
export function mazeHotFile({ hotFile }) {
    let command = 'build';
    let ownOrigin = null;

    const read = () => {
        try {
            return fs.readFileSync(hotFile, 'utf8').trim();
        } catch {
            return null;
        }
    };

    const remove = () => {
        try {
            fs.rmSync(hotFile, { force: true });
        } catch {
            // A missing or inaccessible marker must not prevent Vite from starting.
        }
    };

    const isAlive = origin => new Promise(resolve => {
        let url;
        try {
            url = new URL(origin);
        } catch {
            resolve(false);
            return;
        }
        if (!['http:', 'https:'].includes(url.protocol) || url.hostname === '') {
            resolve(false);
            return;
        }

        const socket = net.connect({
            host: url.hostname,
            port: Number(url.port) || (url.protocol === 'https:' ? 443 : 80),
        });
        let finished = false;
        const done = alive => {
            if (finished) return;
            finished = true;
            socket.destroy();
            resolve(alive);
        };

        socket.setTimeout(400, () => done(false));
        socket.once('connect', () => done(true));
        socket.once('error', () => done(false));
    });

    const originFor = server => {
        const configuredOrigin = server.config.server.origin;
        if (typeof configuredOrigin === 'string' && configuredOrigin !== '') {
            try {
                return new URL(configuredOrigin).origin;
            } catch {
                // Fall through to the actual listening address.
            }
        }

        const address = server.httpServer?.address();
        const protocol = server.config.server.https ? 'https' : 'http';
        const configuredHost = server.config.server.host;
        const host = typeof address === 'object' && address?.address && !['::', '0.0.0.0'].includes(address.address)
            ? address.address
            : (typeof configuredHost === 'string' && !['::', '0.0.0.0'].includes(configuredHost) ? configuredHost : '127.0.0.1');
        const port = typeof address === 'object' && address?.port ? address.port : server.config.server.port;
        const displayHost = host.includes(':') && !host.startsWith('[') ? `[${host}]` : host;

        return `${protocol}://${displayHost}:${port}`;
    };

    return {
        name: 'illuminate-maze:hot-file',

        config(_config, env) {
            command = env.command;
        },

        async buildStart() {
            if (command !== 'build') return;

            const current = read();
            if (current === null || !(await isAlive(current))) {
                remove();
            }
        },

        configureServer(server) {
            if (!server.httpServer || process.env.VITEST) return;

            const write = async () => {
                const origin = originFor(server);
                const current = read();
                if (current !== null && current !== origin && await isAlive(current)) {
                    server.config.logger.info(`  hot-file: already points at a live Vite server (${current}); keeping that server active.`);
                    return;
                }

                ownOrigin = origin;
                fs.mkdirSync(path.dirname(hotFile), { recursive: true });
                fs.writeFileSync(hotFile, ownOrigin);
            };

            server.httpServer.once('listening', () => {
                void write().catch(error => {
                    const detail = error instanceof Error ? error.message : String(error);
                    server.config.logger.error(`  hot-file: unable to write ${hotFile}: ${detail}`);
                });
            });
            server.httpServer.once('close', () => {
                setTimeout(async () => {
                    if (ownOrigin === null || await isAlive(ownOrigin)) return;
                    if (read() === ownOrigin) remove();
                }, 1000);
            });
        },
    };
}
