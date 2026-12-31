"""Read a single small, value-only XLSX submission from stdin. Never extract or run it."""
from datetime import date, datetime
from io import BytesIO, StringIO
import csv
import sys
from zipfile import ZipFile
from defusedxml.ElementTree import fromstring
from openpyxl import load_workbook


def as_csv(data):
    if len(data)>2*1024**2:
        raise ValueError("File too large")
    with ZipFile(BytesIO(data)) as archive:
        parts=archive.infolist()
        if len(parts)>64 or sum(p.file_size for p in parts)>8*1024**2:
            raise ValueError("Workbook too large")
        if len(set(archive.namelist()))!=len(parts):
            raise ValueError("Ambiguous parts")
        for p in parts:
            name=p.filename.lower()
            if not name.endswith((".xml",".rels")) or "externallinks" in name or "embeddings" in name:
                raise ValueError("Only ordinary worksheets are supported")
            root=fromstring(archive.read(p),forbid_dtd=True)
            if any(node.get("TargetMode")=="External" or node.tag.rsplit("}",1)[-1]=="f" for node in root.iter()):
                raise ValueError("Paste values without formulas or external links")
    book=load_workbook(BytesIO(data),read_only=True,keep_links=False)
    try:
        if len(book.worksheets)!=1:
            raise ValueError("Send one worksheet")
        sheet=book.worksheets[0]
        if (sheet.max_column or 0)>64 or (sheet.max_row or 0)>2001:
            raise ValueError("Sheet exceeds practice limits")
        sheet.reset_dimensions()
        stream=StringIO()
        writer=csv.writer(stream)
        for i,row in enumerate(sheet.iter_rows(values_only=True)):
            if i>2000 or len(row)>64 or stream.tell()>2*1024**2:
                raise ValueError("Too many records")
            # Writers commonly omit trailing blanks in nullable columns.
            if i==0:
                width=len(row)
            elif len(row)<width:
                row=tuple(row)+(None,)*(width-len(row))
            writer.writerow(v.date().isoformat() if isinstance(v,datetime) and v.time()==datetime.min.time()
                            else v.isoformat() if isinstance(v,date) else v for v in row)
        return stream.getvalue()
    finally:
        book.close()


if __name__=="__main__":
    try:
        sys.stdout.buffer.write(as_csv(sys.stdin.buffer.read(2*1024**2+1)).encode("utf8"))
    except Exception:
        sys.exit(1)
