import fs from 'node:fs';
import { del, put } from '@vercel/blob';
import { handleUpload } from '@vercel/blob/client';

const [operation, pathnameOrUrl, filePath, mimeType] = process.argv.slice(2);

async function readStdin() {
  const chunks = [];
  for await (const chunk of process.stdin) {
    chunks.push(chunk);
  }
  return Buffer.concat(chunks).toString('utf8');
}

try {
  if (operation === 'put') {
    if (!pathnameOrUrl || !filePath || !mimeType) {
      throw new Error('Missing blob upload arguments.');
    }
    const blob = await put(pathnameOrUrl, fs.createReadStream(filePath), {
      access: 'public',
      addRandomSuffix: true,
      cacheControlMaxAge: 60 * 60 * 24 * 30,
      contentType: mimeType,
    });
    process.stdout.write(JSON.stringify({ url: blob.url }));
  } else if (operation === 'delete') {
    if (!pathnameOrUrl) {
      throw new Error('Missing blob URL.');
    }
    await del(pathnameOrUrl);
    process.stdout.write(JSON.stringify({ deleted: true }));
  } else if (operation === 'handle-upload') {
    const requestBody = JSON.parse(await readStdin());
    const request = new Request(requestBody.url, {
      method: 'POST',
      headers: requestBody.headers,
      body: JSON.stringify(requestBody.body),
    });
    const response = await handleUpload({
      body: requestBody.body,
      request,
      onBeforeGenerateToken: async (pathname, clientPayload) => {
        let payload = {};
        try {
          payload = JSON.parse(clientPayload || '{}');
        } catch {
          throw new Error('Invalid upload payload.');
        }
        const folder = typeof payload.folder === 'string' ? payload.folder : '';
        if (!/^(hero|services|service-pages|experience|portfolio|admin-avatar|bookings)$/.test(folder)) {
          throw new Error('Invalid upload destination.');
        }
        if (!pathname.startsWith(`${folder}/`)) {
          throw new Error('Invalid upload pathname.');
        }
        return {
          allowedContentTypes: [
            'image/jpeg',
            'image/png',
            'image/webp',
            'video/mp4',
            'video/quicktime',
            'video/webm',
          ],
          maximumSizeInBytes: 100 * 1024 * 1024,
          addRandomSuffix: true,
          tokenPayload: JSON.stringify({ folder }),
        };
      },
    });
    process.stdout.write(JSON.stringify(response));
  } else {
    throw new Error(`Unsupported blob operation: ${operation}`);
  }
} catch (error) {
  process.stderr.write(error instanceof Error ? error.message : String(error));
  process.exitCode = 1;
}
