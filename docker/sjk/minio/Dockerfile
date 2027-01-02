# Image resmi minio/minio dan minio/mc tidak lagi tersedia untuk umum di Docker Hub maupun quay.io,
# jadi keduanya dibangun dari kode sumber resminya (github.com/minio) pada versi yang dikunci.
FROM golang:1.25-alpine AS build
ENV CGO_ENABLED=0
RUN go install -trimpath -ldflags="-s -w" github.com/minio/mc@v0.0.0-20251106162529-77f82e18b540
RUN go install -trimpath -ldflags="-s -w" github.com/minio/minio@v0.0.0-20260212201848-7aac2a2c5b7c

FROM alpine:3.22
RUN apk add --no-cache ca-certificates \
    && adduser -D -u 1000 minio \
    && mkdir /data && chown minio:minio /data
COPY --from=build /go/bin/minio /go/bin/mc /usr/local/bin/
COPY siapkan-bucket.sh /usr/local/bin/siapkan-bucket
RUN chmod 755 /usr/local/bin/siapkan-bucket
USER minio
VOLUME /data
EXPOSE 9000 9001
CMD ["minio", "server", "/data", "--address", ":9000", "--console-address", ":9001"]
