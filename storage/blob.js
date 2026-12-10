import fs from 'node:fs';
import { del, put } from '@vercel/blob';

const [operation, pathnameOrUrl, filePath, mimeType] = process.argv.slice(2);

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
  } else {
    throw new Error(`Unsupported blob operation: ${operation}`);
  }
} catch (error) {
  process.stderr.write(error instanceof Error ? error.message : String(error));
  process.exitCode = 1;
}
