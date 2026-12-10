group "default" {
  targets = ["mikhmon"]
}

target "mikhmon" {
  context = "."
  dockerfile = "Dockerfile"
  tags = ["mikhmon:latest"]
  platforms = ["linux/amd64", "linux/arm64"]
  cache-from = ["type=registry,ref=mikhmon:buildcache"]
  cache-to = ["type=registry,ref=mikhmon:buildcache,mode=max"]
}